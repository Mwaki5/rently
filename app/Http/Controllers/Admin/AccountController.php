<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\Tenancy;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Display every account on the platform.
     */
    public function index(): View
    {
        $accounts = Account::query()
            ->with(['users' => fn ($query) => $query->orderBy('id')])
            ->withCount('users')
            ->latest()
            ->latest('id')
            ->paginate(15);

        return view('admin.accounts.index', [
            'accounts' => $accounts,
        ]);
    }

    /**
     * Display one account and its portfolio.
     */
    public function show(Account $account, Tenancy $tenancy): View
    {
        $portfolio = $tenancy->runFor($account, function () use ($account): array {
            $account->load('users');

            return [
                'propertiesCount' => $account->properties()->count(),
                'unitsCount' => $account->units()->count(),
                'activeTenantsCount' => $account->tenants()->active()->count(),
                'properties' => $account->properties()
                    ->withCount('units')
                    ->latest()
                    ->latest('id')
                    ->limit(6)
                    ->get(),
                'tenants' => $account->tenants()
                    ->with(['unit.property', 'unit.unitType', 'latestLease'])
                    ->latest()
                    ->latest('id')
                    ->limit(6)
                    ->get(),
            ];
        });

        return view('admin.accounts.show', [
            'account' => $account,
            ...$portfolio,
        ]);
    }
}
