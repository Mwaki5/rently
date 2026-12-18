<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Models\Lease;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaseManager
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Update the editable terms of an existing lease.
     *
     * @param  array{monthly_rent: mixed, ends_on?: mixed, deposit_amount?: mixed, notes?: ?string}  $attributes
     */
    public function update(Lease $lease, array $attributes): Lease
    {
        return DB::transaction(function () use ($lease, $attributes): Lease {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->id);
            $invoice = $lease->lockCurrentDepositInvoice();

            $deposit = array_key_exists('deposit_amount', $attributes)
                ? round((float) $attributes['deposit_amount'], 2)
                : (float) $lease->deposit_amount;

            if ($invoice !== null
                && (float) $invoice->amount_paid > 0
                && $deposit !== round((float) $lease->deposit_amount, 2)) {
                throw ValidationException::withMessages([
                    'deposit_amount' => 'The deposit cannot change after a payment has been recorded.',
                ]);
            }

            $lease->update([
                'monthly_rent' => $attributes['monthly_rent'],
                'ends_on' => $attributes['ends_on'] ?? null,
                'deposit_amount' => $deposit,
                'notes' => $attributes['notes'] ?? null,
            ]);

            app(InvoiceIssuer::class)->syncDepositInvoice($lease);

            $lease->loadMissing('unit');

            $this->audit->log(
                AuditAction::LeaseUpdated,
                (int) $lease->account_id,
                "Updated lease terms for {$lease->unit?->name}",
                subject: $lease,
                properties: [
                    'monthly_rent' => round((float) $lease->monthly_rent, 2),
                    'deposit_amount' => round((float) $lease->deposit_amount, 2),
                ],
            );

            return $lease;
        });
    }
}
