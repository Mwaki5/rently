<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Display every account on the platform with optional filters.
     */
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $status = AccountStatus::tryFrom((string) $request->query('status'));
        $type = AccountType::tryFrom((string) $request->query('type'));
        $searchPattern = '%'.mb_strtolower($search).'%';

        $accounts = Account::query()
            ->with(['users' => fn ($query) => $query
                ->where('role', UserRole::Owner)
                ->orderBy('id')
                ->limit(1)])
            ->withCount('users')
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->when($type !== null, fn ($query) => $query->where('type', $type->value))
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(accounts.name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(accounts.email) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(accounts.phone) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(accounts.registration_number) LIKE ?', [$searchPattern])
                        ->orWhereHas('users', fn ($userQuery) => $userQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$searchPattern]));
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'search' => $search,
            'status' => $status?->value,
            'type' => $type?->value,
            'statuses' => AccountStatus::cases(),
            'types' => AccountType::cases(),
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

        $activities = $account->activities()
            ->latest('created_at')
            ->latest('id')
            ->paginate(10, ['*'], 'activities_page')
            ->withQueryString();

        return view('admin.accounts.show', [
            'account' => $account,
            'activities' => $activities,
            ...$portfolio,
        ]);
    }
}
