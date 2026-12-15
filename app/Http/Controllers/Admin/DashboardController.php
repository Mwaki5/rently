<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Property;
use App\Models\Scopes\AccountScope;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display platform-wide totals and recent activity.
     */
    public function __invoke(): View
    {
        $accountStatuses = Account::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $userRoles = User::query()
            ->selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $stats = [
            'accounts' => Account::query()->count(),
            'active_accounts' => (int) ($accountStatuses[AccountStatus::Active->value] ?? 0),
            'pending_accounts' => (int) ($accountStatuses[AccountStatus::Pending->value] ?? 0),
            'suspended_accounts' => (int) ($accountStatuses[AccountStatus::Suspended->value] ?? 0),
            'users' => User::query()->count(),
            'super_admins' => (int) ($userRoles[UserRole::SuperAdmin->value] ?? 0),
            'properties' => Property::withoutGlobalScope(AccountScope::class)->count(),
            'units' => Unit::withoutGlobalScope(AccountScope::class)->count(),
            'active_tenants' => Tenant::withoutGlobalScope(AccountScope::class)
                ->where('status', TenantStatus::Active)
                ->count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentAccounts' => Account::query()->latest()->latest('id')->limit(6)->get(),
            'recentUsers' => User::query()->with('account')->latest()->latest('id')->limit(6)->get(),
        ]);
    }
}
