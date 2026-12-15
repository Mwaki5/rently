<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\Lease;
use Illuminate\Support\Carbon;

class RentSchedule
{
    /**
     * The next rent period that would be issued for a lease.
     *
     * @return array{start: Carbon, end: Carbon, due: Carbon}
     */
    public function nextPeriod(Lease $lease): array
    {
        $latest = $lease->rentInvoices()
            ->whereNotNull('period_start')
            ->where('status', '!=', InvoiceStatus::Void->value)
            ->orderByDesc('period_start')
            ->first();

        $start = $latest?->period_start?->copy()->addMonthNoOverflow()->startOfMonth()
            ?? $lease->starts_on->copy()->startOfMonth();

        return [
            'start' => $start,
            'end' => $start->copy()->endOfMonth(),
            'due' => $start->copy(),
        ];
    }
}
