<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Models\Lease;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepositSettlement
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Summarise the deposit position for a given damage amount.
     *
     * @return array{held: float, damages: float, refund: float, uncovered: float}
     */
    public function quote(Lease $lease, float $damages): array
    {
        $held = $lease->depositHeld();
        $damages = max(0.0, round($damages, 2));

        return [
            'held' => $held,
            'damages' => $damages,
            'refund' => max(0.0, round($held - $damages, 2)),
            'uncovered' => max(0.0, round($damages - $held, 2)),
        ];
    }

    /**
     * Record the refund of a closed lease's remaining deposit.
     *
     * @param  array{refunded_on: mixed, refund_method: mixed, refund_reference?: ?string}  $attributes
     */
    public function recordRefund(Lease $lease, array $attributes): Lease
    {
        return DB::transaction(function () use ($lease, $attributes): Lease {
            $lease = Lease::query()->lockForUpdate()->findOrFail($lease->id);

            if ($lease->isActive()) {
                throw ValidationException::withMessages([
                    'refund' => 'End the lease before refunding the deposit.',
                ]);
            }

            if ($lease->hasRefundBeenPaid()) {
                throw ValidationException::withMessages([
                    'refund' => 'The deposit for this lease has already been refunded.',
                ]);
            }

            $lease->load('depositInvoice');

            $held = $lease->depositHeld();

            if ($held <= 0) {
                $lease->update(['settled_at' => $lease->settled_at ?? now()]);

                return $lease;
            }

            $refund = $lease->refundDue();

            $lease->update([
                'deposit_refund_amount' => $refund,
                'deposit_refunded_on' => $attributes['refunded_on'],
                'refund_method' => $attributes['refund_method'],
                'refund_reference' => $attributes['refund_reference'] ?? null,
                'settled_at' => now(),
            ]);

            $lease->loadMissing(['tenant', 'account']);

            $tenantName = $lease->tenant?->name;
            $description = 'Recorded deposit refund of '.Money::format($refund, $lease->account?->currency);

            if ($tenantName !== null) {
                $description .= " for {$tenantName}";
            }

            $this->audit->log(
                AuditAction::DepositRefundRecorded,
                (int) $lease->account_id,
                $description,
                subject: $lease,
                properties: [
                    'refund_amount' => $refund,
                    'method' => $lease->refund_method?->label(),
                    'refunded_on' => $lease->deposit_refunded_on?->toDateString(),
                ],
            );

            return $lease;
        });
    }
}
