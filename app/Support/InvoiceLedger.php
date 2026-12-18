<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies money to invoices.
 *
 * Manual payments are recorded already settled. Bank/M-Pesa collections are
 * registered with `createPending`, then confirmed (`settle`) or abandoned
 * (`fail`) by a verified provider callback. Provider callbacks have no
 * authenticated session, so they must resolve the owning account and wrap the
 * call in `Tenancy::runFor($account, ...)`.
 */
class InvoiceLedger
{
    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Record a confirmed payment entered by the owner.
     *
     * Manual payments are settled immediately because the owner has already
     * received the money. Provider collections start as pending instead (see
     * `createPending`) and are confirmed through `settle`.
     *
     * @param  array{amount: mixed, paid_on: mixed, method: mixed, reference?: ?string, notes?: ?string}  $attributes
     */
    public function recordPayment(Invoice $invoice, array $attributes): Payment
    {
        return DB::transaction(function () use ($invoice, $attributes): Payment {
            $invoice = $this->lockInvoice($invoice);

            $amount = $this->validateAmount($invoice, $attributes['amount']);

            return $this->createPayment($invoice, $amount, $attributes, [
                'channel' => PaymentChannel::Manual,
                'status' => PaymentStatus::Settled,
                'confirmed_at' => now(),
            ]);
        });
    }

    /**
     * Apply one payment across a tenant's open invoices, oldest due first.
     *
     * The owner picks a tenant and an amount; the ledger decides which
     * invoices are cleared, so no invoice has to be selected upfront.
     *
     * @param  array{amount: mixed, paid_on: mixed, method: mixed, reference?: ?string, notes?: ?string}  $attributes
     * @return array<int, array{invoice: Invoice, payment: Payment}>
     */
    public function recordForTenant(Tenant $tenant, array $attributes): array
    {
        return DB::transaction(function () use ($tenant, $attributes): array {
            $amount = round((float) $attributes['amount'], 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter a payment amount greater than zero.',
                ]);
            }

            $invoices = Invoice::query()
                ->where('tenant_id', $tenant->id)
                ->open()
                ->orderBy('due_on')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (Invoice $invoice): bool => $this->availableBalance($invoice) > 0)
                ->values();

            $available = round($invoices->sum(fn (Invoice $invoice): float => $this->availableBalance($invoice)), 2);

            if ($available <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'This tenant has no outstanding invoices to pay.',
                ]);
            }

            if ($amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment cannot exceed the tenant’s outstanding balance.',
                ]);
            }

            $remaining = $amount;
            $allocations = [];

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $applied = round(min($remaining, $this->availableBalance($invoice)), 2);

                if ($applied <= 0) {
                    continue;
                }

                $payment = $this->createPayment($invoice, $applied, $attributes, [
                    'channel' => PaymentChannel::Manual,
                    'status' => PaymentStatus::Settled,
                    'confirmed_at' => now(),
                ]);

                $allocations[] = ['invoice' => $invoice, 'payment' => $payment];
                $remaining = round($remaining - $applied, 2);
            }

            return $allocations;
        });
    }

    /**
     * Register a collection that is waiting for a bank or M-Pesa confirmation.
     *
     * The invoice balance is untouched until the provider calls back and the
     * payment is passed to `settle`.
     *
     * @param  array{amount: mixed, paid_on: mixed, method: mixed, reference?: ?string, notes?: ?string}  $attributes
     */
    public function createPending(
        Invoice $invoice,
        array $attributes,
        PaymentChannel $channel,
        string $provider,
        ?string $providerReference = null,
        array $payload = [],
    ): Payment {
        return DB::transaction(function () use ($invoice, $attributes, $channel, $provider, $providerReference, $payload): Payment {
            $invoice = $this->lockInvoice($invoice);

            $amount = $this->validateAmount($invoice, $attributes['amount']);

            return $this->createPayment($invoice, $amount, $attributes, [
                'channel' => $channel,
                'status' => PaymentStatus::Pending,
                'provider' => $provider,
                'provider_reference' => $providerReference,
                'payload' => $payload === [] ? null : $payload,
            ]);
        });
    }

    /**
     * Confirm a pending collection and apply it to the invoice balance.
     *
     * This is the entry point a verified bank/M-Pesa callback should call.
     *
     * @param  array<string, mixed>  $payload
     */
    public function settle(Payment $payment, ?string $providerReference = null, array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $providerReference, $payload): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isVoided()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has been voided and cannot be settled.',
                ]);
            }

            if (! $payment->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only pending payments can be confirmed.',
                ]);
            }

            $invoice = $this->lockInvoice($payment->invoice()->firstOrFail());

            $this->validateAmount($invoice, $payment->amount, $payment->id);

            $payment->update([
                'status' => PaymentStatus::Settled,
                'confirmed_at' => now(),
                'provider_reference' => $providerReference ?? $payment->provider_reference,
                'payload' => $this->mergePayload($payment, $payload),
            ]);

            $this->recalculate($invoice);

            $this->audit->log(
                AuditAction::PaymentSettled,
                (int) $invoice->account_id,
                "Settled payment {$payment->number} of ".Money::format((float) $payment->amount, $this->currencyFor($invoice))." against {$invoice->number}",
                subject: $payment,
                properties: [
                    'payment' => $payment->number,
                    'invoice' => $invoice->number,
                    'amount' => round((float) $payment->amount, 2),
                    'channel' => $payment->channel->label(),
                ],
            );

            return $payment;
        });
    }

    /**
     * Mark a pending collection as failed without touching the invoice.
     *
     * @param  array<string, mixed>  $payload
     */
    public function fail(Payment $payment, ?string $reason = null, array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $payload): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isVoided()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has been voided and cannot fail.',
                ]);
            }

            if (! $payment->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only pending payments can be marked as failed.',
                ]);
            }

            $payment->update([
                'status' => PaymentStatus::Failed,
                'failure_reason' => $reason,
                'payload' => $this->mergePayload($payment, $payload),
            ]);

            $description = "Failed payment {$payment->number}";

            if (filled($reason)) {
                $description .= " ({$reason})";
            }

            $this->audit->log(
                AuditAction::PaymentFailed,
                (int) $payment->account_id,
                $description,
                subject: $payment,
                properties: array_filter([
                    'payment' => $payment->number,
                    'invoice_id' => $payment->invoice_id,
                    'amount' => round((float) $payment->amount, 2),
                    'reason' => $reason,
                ], fn (mixed $value): bool => $value !== null),
            );

            return $payment;
        });
    }

    /**
     * Recompute the cached paid amount and status of an invoice.
     */
    public function recalculate(Invoice $invoice): Invoice
    {
        if ($invoice->isVoided()) {
            return $invoice;
        }

        $paid = round((float) $invoice->payments()
            ->settled()
            ->sum('amount'), 2);

        $total = (float) $invoice->total_amount;

        $status = match (true) {
            $paid <= 0 => InvoiceStatus::Issued,
            $paid >= $total => InvoiceStatus::Paid,
            default => InvoiceStatus::Partial,
        };

        $invoice->update([
            'amount_paid' => $paid,
            'status' => $status,
        ]);

        return $invoice;
    }

    /**
     * Void a recorded payment and reopen the invoice balance.
     */
    public function voidPayment(Payment $payment, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $reason): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isVoided()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been voided.',
                ]);
            }

            if (! $payment->isSettled()) {
                throw ValidationException::withMessages([
                    'payment' => 'Only settled payments can be voided.',
                ]);
            }

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);

            if ($invoice->type === InvoiceType::Deposit) {
                $lease = Lease::query()->lockForUpdate()->findOrFail($invoice->lease_id);

                if ($lease->hasRefundBeenPaid()) {
                    throw ValidationException::withMessages([
                        'payment' => 'A deposit payment cannot be voided after its refund has been recorded.',
                    ]);
                }
            }

            $payment->update([
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $this->recalculate($invoice);

            $description = "Voided payment {$payment->number} against {$invoice->number}";

            if (filled($reason)) {
                $description .= " ({$reason})";
            }

            $this->audit->log(
                AuditAction::PaymentVoided,
                (int) $payment->account_id,
                $description,
                subject: $payment,
                properties: array_filter([
                    'payment' => $payment->number,
                    'invoice' => $invoice->number,
                    'amount' => round((float) $payment->amount, 2),
                    'reason' => $reason,
                ], fn (mixed $value): bool => $value !== null),
            );

            return $payment;
        });
    }

    /**
     * Void an unpaid invoice.
     */
    public function voidInvoice(Invoice $invoice, ?string $reason = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason): Invoice {
            $invoice = $this->lockInvoice($invoice);

            if ($invoice->isVoided()) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice has already been voided.',
                ]);
            }

            if ((float) $invoice->amount_paid > 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Void the recorded payments before voiding this invoice.',
                ]);
            }

            if ($invoice->payments()->pending()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Resolve the pending payments before voiding this invoice.',
                ]);
            }

            $invoice->update([
                'status' => InvoiceStatus::Void,
                'amount_paid' => 0,
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $description = "Voided invoice {$invoice->number}";

            if (filled($reason)) {
                $description .= " ({$reason})";
            }

            $this->audit->log(
                AuditAction::InvoiceVoided,
                (int) $invoice->account_id,
                $description,
                subject: $invoice,
                properties: array_filter([
                    'invoice' => $invoice->number,
                    'type' => $invoice->type->value,
                    'amount' => round((float) $invoice->total_amount, 2),
                    'reason' => $reason,
                ], fn (mixed $value): bool => $value !== null),
            );

            return $invoice;
        });
    }

    private function lockInvoice(Invoice $invoice): Invoice
    {
        $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

        if ($invoice->isVoided()) {
            throw ValidationException::withMessages([
                'amount' => 'This invoice has been voided and cannot accept payments.',
            ]);
        }

        return $invoice;
    }

    private function validateAmount(Invoice $invoice, mixed $amount, ?int $excludingPaymentId = null): float
    {
        $amount = round((float) $amount, 2);
        $available = $this->availableBalance($invoice, $excludingPaymentId);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Enter a payment amount greater than zero.',
            ]);
        }

        if ($amount > $available) {
            throw ValidationException::withMessages([
                'amount' => 'The payment cannot exceed the balance available after pending collections.',
            ]);
        }

        return $amount;
    }

    /**
     * Balance that is not already reserved by a pending provider collection.
     */
    private function availableBalance(Invoice $invoice, ?int $excludingPaymentId = null): float
    {
        $pending = (float) $invoice->payments()
            ->pending()
            ->when($excludingPaymentId !== null, fn ($query) => $query->whereKeyNot($excludingPaymentId))
            ->sum('amount');

        return round($invoice->balance() - $pending, 2);
    }

    /**
     * @param  array{amount: mixed, paid_on: mixed, method: mixed, reference?: ?string, notes?: ?string}  $attributes
     * @param  array<string, mixed>  $state
     */
    private function createPayment(Invoice $invoice, float $amount, array $attributes, array $state): Payment
    {
        [$serial, $number] = $this->numberGenerator->nextReceiptNumber(
            (int) $invoice->account_id,
            Carbon::parse($attributes['paid_on'])->year,
        );

        $payment = $invoice->payments()->create([
            'account_id' => $invoice->account_id,
            'serial' => $serial,
            'number' => $number,
            'amount' => $amount,
            'paid_on' => $attributes['paid_on'],
            'method' => $attributes['method'],
            'reference' => $attributes['reference'] ?? null,
            'notes' => $attributes['notes'] ?? null,
            ...$state,
        ]);

        if ($payment->isSettled()) {
            $this->recalculate($invoice->fresh());

            $this->audit->log(
                AuditAction::PaymentRecorded,
                (int) $invoice->account_id,
                "Recorded payment {$payment->number} of ".Money::format($amount, $this->currencyFor($invoice))." against {$invoice->number}",
                subject: $payment,
                properties: [
                    'payment' => $payment->number,
                    'invoice' => $invoice->number,
                    'amount' => round($amount, 2),
                    'method' => $payment->method->label(),
                    'channel' => $payment->channel->label(),
                ],
            );
        }

        return $payment;
    }

    private function currencyFor(Invoice $invoice): string
    {
        return Account::query()->find($invoice->account_id)?->currency ?? config('app.currency', 'KES');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function mergePayload(Payment $payment, array $payload): ?array
    {
        $merged = array_merge($payment->payload ?? [], $payload);

        return $merged === [] ? null : $merged;
    }
}
