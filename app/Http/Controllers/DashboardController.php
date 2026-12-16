<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\UnitStatus;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the account dashboard.
     */
    public function __invoke(Request $request, Tenancy $tenancy): View
    {
        $account = $tenancy->requireAccount();

        $propertiesCount = $account->properties()->count();
        $unitTypesCount = $account->unitTypes()->count();
        $activeTenantsCount = $account->tenants()->active()->count();

        $unitStatusCounts = $account->units()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $unitsCount = (int) $unitStatusCounts->sum();
        $vacantCount = (int) ($unitStatusCounts[UnitStatus::Vacant->value] ?? 0);
        $occupiedCount = (int) ($unitStatusCounts[UnitStatus::Occupied->value] ?? 0);
        $occupancyRate = $unitsCount > 0 ? (int) round(($occupiedCount / $unitsCount) * 100) : 0;

        $expectedMonthlyRent = (float) $account->units()
            ->where('status', UnitStatus::Occupied)
            ->sum('monthly_rent');

        $collected = (float) $account->payments()
            ->settled()
            ->whereBetween('paid_on', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('amount');

        $outstanding = (float) $account->invoices()
            ->whereIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Partial->value])
            ->selectRaw('coalesce(sum(total_amount - amount_paid), 0) as balance')
            ->value('balance');

        $depositPaid = (float) $account->invoices()
            ->where('type', InvoiceType::Deposit->value)
            ->where('status', '!=', InvoiceStatus::Void->value)
            ->sum('amount_paid');

        $refunded = (float) $account->leases()
            ->whereNotNull('deposit_refunded_on')
            ->sum('deposit_refund_amount');

        $depositsHeld = max(0.0, round($depositPaid - $refunded, 2));

        $hasProperties = $propertiesCount > 0;
        $hasUnitTypes = $unitTypesCount > 0;
        $hasUnits = $unitsCount > 0;
        $hasLeases = $account->leases()->exists();
        $hasPayments = $account->payments()->exists();

        $setupSteps = [
            [
                'title' => __('Add a property'),
                'description' => __('Create the building or location where you rent out units.'),
                'href' => route('properties.index'),
                'complete' => $hasProperties,
                'available' => true,
            ],
            [
                'title' => __('Create a unit type'),
                'description' => __('Set a reusable rent and deposit for rooms such as bedsitters or shops.'),
                'href' => route('unit-types.index'),
                'complete' => $hasUnitTypes,
                'available' => $hasProperties,
            ],
            [
                'title' => __('Add your units'),
                'description' => __('Create the rooms or spaces tenants can lease.'),
                'href' => route('units.index'),
                'complete' => $hasUnits,
                'available' => $hasProperties && $hasUnitTypes,
            ],
            [
                'title' => __('Start your first lease'),
                'description' => __('Add a tenant to a vacant unit to create the lease and initial invoices.'),
                'href' => route('tenants.index'),
                'complete' => $hasLeases,
                'available' => $hasUnits,
            ],
            [
                'title' => __('Record your first payment'),
                'description' => __('Record a tenant payment and track it against open invoices.'),
                'href' => route('payments.index'),
                'complete' => $hasPayments,
                'available' => $hasLeases,
            ],
        ];

        $setupCompleteCount = collect($setupSteps)->where('complete', true)->count();

        $stats = [
            'properties' => $propertiesCount,
            'active_tenants' => $activeTenantsCount,
            'units' => $unitsCount,
            'vacant' => $vacantCount,
            'occupied' => $occupiedCount,
            'occupancy_rate' => $occupancyRate,
            'expected_monthly_rent' => $expectedMonthlyRent,
            'collected' => round($collected, 2),
            'collected_progress' => $expectedMonthlyRent > 0
                ? (int) min(100, round(($collected / $expectedMonthlyRent) * 100))
                : 0,
            'outstanding' => round($outstanding, 2),
            'deposits_held' => $depositsHeld,
            'month' => now()->format('F Y'),
        ];

        $recentProperties = $account->properties()
            ->withCount([
                'units',
                'units as vacant_units_count' => fn ($query) => $query->where('status', UnitStatus::Vacant),
            ])
            ->latest()
            ->latest('id')
            ->limit(4)
            ->get();

        $vacantUnits = $account->units()
            ->where('status', UnitStatus::Vacant)
            ->with('property')
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'account' => $account,
            'stats' => $stats,
            'setupSteps' => $setupSteps,
            'setupCompleteCount' => $setupCompleteCount,
            'showSetupChecklist' => $setupCompleteCount < count($setupSteps),
            'recentProperties' => $recentProperties,
            'vacantUnits' => $vacantUnits,
        ]);
    }
}
