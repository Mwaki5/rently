<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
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
            ->with(['users' => fn ($query) => $query
                ->where('role', UserRole::Owner)
                ->orderBy('id')
                ->limit(1)])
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
            return [
                'propertiesCount' => $account->properties()->count(),
                'unitsCount' => $account->units()->count(),
                'activeTenantsCount' => $account->tenants()->active()->count(),
                'usersCount' => $account->users()->count(),
                'users' => $account->users()
                    ->orderBy('name')
                    ->paginate(10, ['*'], 'users_page')
                    ->withQueryString(),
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
