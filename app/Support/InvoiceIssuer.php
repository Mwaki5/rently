<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Unit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceIssuer
{
    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Issue the security deposit invoice if the lease requires one.
     */
    public function issueDeposit(Lease $lease): ?Invoice
    {
        return DB::transaction(fn (): ?Invoice => $this->syncDepositInvoice($lease));
    }

    /**
     * Issue the first month's rent invoice for a new lease.
     */
    public function issueFirstMonthRent(Lease $lease): Invoice
    {
        return DB::transaction(function () use ($lease): Invoice {
            $periodStart = $lease->starts_on->copy()->startOfMonth();

            $existing = $lease->rentInvoices()
                ->whereDate('period_start', $periodStart->toDateString())
                ->where('status', '!=', InvoiceStatus::Void->value)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            return $this->createInvoice(
                $lease,
                InvoiceType::Rent,
                "First month rent — {$periodStart->format('F Y')} — {$this->unitLabel($lease)}",
                (string) $lease->monthly_rent,
                $lease->starts_on->copy(),
                $lease->starts_on->copy(),
                $periodStart,
                $periodStart->copy()->endOfMonth(),
            );
        });
    }

    /**
     * Issue the next uncovered rent month for an active lease.
     */
    public function issueNextRent(Lease $lease): Invoice
    {
        return DB::transaction(function () use ($lease): Invoice {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->id);

            if (! $lease->isActive()) {
                throw ValidationException::withMessages([
                    'lease' => 'Rent invoices can only be issued for an active lease.',
                ]);
            }

            $periodStart = $this->nextRentPeriodStart($lease);

            $duplicate = $lease->rentInvoices()
                ->whereDate('period_start', $periodStart->toDateString())
                ->where('status', '!=', InvoiceStatus::Void->value)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'lease' => 'A rent invoice already exists for '.$periodStart->format('F Y').'.',
                ]);
            }

            return $this->createInvoice(
                $lease,
                InvoiceType::Rent,
                "Rent — {$periodStart->format('F Y')} — {$this->unitLabel($lease)}",
                (string) $lease->monthly_rent,
                $periodStart,
                $periodStart,
                $periodStart,
                $periodStart->copy()->endOfMonth(),
            );
        });
    }

    /**
     * Create, update or remove the deposit invoice so it matches the lease terms.
     */
    public function syncDepositInvoice(Lease $lease): ?Invoice
    {
        return DB::transaction(function () use ($lease): ?Invoice {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->id);

            $invoice = $lease->lockCurrentDepositInvoice();

            $deposit = round((float) $lease->deposit_amount, 2);

            if ($invoice !== null
                && round((float) $invoice->total_amount, 2) !== $deposit
                && $invoice->payments()->pending()->exists()) {
                throw ValidationException::withMessages([
                    'deposit_amount' => 'The deposit cannot change while a payment is awaiting confirmation.',
                ]);
            }

            if ($deposit <= 0) {
                if ($invoice === null) {
                    return null;
                }

                if ((float) $invoice->amount_paid > 0) {
                    throw ValidationException::withMessages([
                        'deposit_amount' => 'The deposit cannot be removed after a payment has been recorded.',
                    ]);
                }

                if (! $invoice->isVoided()) {
                    $invoice->update([
                        'status' => InvoiceStatus::Void,
                        'voided_at' => now(),
                        'void_reason' => 'Security deposit removed from the lease.',
                    ]);
                }

                return null;
            }

            $description = "Security deposit — {$this->unitLabel($lease)}";

            if ($invoice === null || $invoice->isVoided()) {
                return $this->createInvoice(
                    $lease,
                    InvoiceType::Deposit,
                    $description,
                    (string) $deposit,
                    $lease->starts_on->copy(),
                    $lease->starts_on->copy(),
                    null,
                    null,
                );
            }

            if ((float) $invoice->amount_paid > 0) {
                if (round((float) $invoice->total_amount, 2) !== $deposit) {
                    throw ValidationException::withMessages([
                        'deposit_amount' => 'The deposit cannot change after a payment has been recorded.',
                    ]);
                }

                return $invoice;
            }

            $invoice->update([
                'total_amount' => $deposit,
                'due_on' => $lease->starts_on,
                'issued_on' => $lease->starts_on,
            ]);

            $line = $invoice->lines()->first();

            if ($line === null) {
                $invoice->lines()->create([
                    'account_id' => $invoice->account_id,
                    'type' => InvoiceType::Deposit,
                    'description' => $description,
                    'amount' => $deposit,
                ]);
            } else {
                $line->update([
                    'description' => $description,
                    'amount' => $deposit,
                ]);
            }

            return $invoice;
        });
    }

    private function nextRentPeriodStart(Lease $lease): Carbon
    {
        $latest = $lease->rentInvoices()
            ->whereNotNull('period_start')
            ->where('status', '!=', InvoiceStatus::Void->value)
            ->orderByDesc('period_start')
            ->first();

        if ($latest === null || $latest->period_start === null) {
            return $lease->starts_on->copy()->startOfMonth();
        }

        return $latest->period_start->copy()->addMonthNoOverflow()->startOfMonth();
    }

    private function createInvoice(
        Lease $lease,
        InvoiceType $type,
        string $description,
        string $amount,
        Carbon $issuedOn,
        Carbon $dueOn,
        ?Carbon $periodStart,
        ?Carbon $periodEnd,
    ): Invoice {
        [$serial, $number] = $this->numberGenerator->nextInvoiceNumber(
            (int) $lease->account_id,
            $issuedOn->year,
        );

        $invoice = $lease->invoices()->create([
            'account_id' => $lease->account_id,
            'tenant_id' => $lease->tenant_id,
            'serial' => $serial,
            'number' => $number,
            'type' => $type,
            'status' => InvoiceStatus::Issued,
            'issued_on' => $issuedOn,
            'due_on' => $dueOn,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'total_amount' => $amount,
            'amount_paid' => 0,
        ]);

        $invoice->lines()->create([
            'account_id' => $lease->account_id,
            'type' => $type,
            'description' => $description,
            'amount' => $amount,
        ]);

        $currency = Account::query()->find($lease->account_id)?->currency ?? config('app.currency', 'KES');

        $this->audit->log(
            AuditAction::InvoiceIssued,
            (int) $lease->account_id,
            'Issued '.mb_strtolower($type->label())." invoice {$invoice->number} for ".Money::format((float) $amount, $currency),
            subject: $invoice,
            properties: [
                'invoice' => $invoice->number,
                'type' => $type->value,
                'amount' => round((float) $amount, 2),
            ],
        );

        return $invoice;
    }

    private function unitLabel(Lease $lease): string
    {
        /** @var Unit|null $unit */
        $unit = $lease->unit()->with('property')->first();

        if ($unit === null) {
            return 'Unit';
        }

        return $unit->property === null
            ? $unit->name
            : "{$unit->name}, {$unit->property->name}";
    }
}
