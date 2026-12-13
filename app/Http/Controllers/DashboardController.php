<?php

namespace App\Http\Controllers;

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

        $collected = 0.0;
        $expenses = 0.0;

        $stats = [
            'properties' => $propertiesCount,
            'units' => $unitsCount,
            'vacant' => $vacantCount,
            'occupied' => $occupiedCount,
            'occupancy_rate' => $occupancyRate,
            'expected_monthly_rent' => $expectedMonthlyRent,
            'collected' => $collected,
            'expenses' => $expenses,
            'net_income' => $collected - $expenses,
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
            'recentProperties' => $recentProperties,
            'vacantUnits' => $vacantUnits,
        ]);
    }
}
