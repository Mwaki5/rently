<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;

class AccountStatusController extends Controller
{
    /**
     * Approve a pending account.
     */
    public function approve(Account $account): RedirectResponse
    {
        $account->update([
            'status' => AccountStatus::Active,
            'approved_at' => $account->approved_at ?? now(),
        ]);

        return redirect()
            ->route('admin.accounts.show', $account)
            ->with('success', 'Account approved.');
    }

    /**
     * Suspend an account.
     */
    public function suspend(Account $account): RedirectResponse
    {
        $account->update(['status' => AccountStatus::Suspended]);

        return redirect()
            ->route('admin.accounts.show', $account)
            ->with('success', 'Account suspended.');
    }

    /**
     * Reactivate a suspended or pending account.
     */
    public function reactivate(Account $account): RedirectResponse
    {
        $account->update([
            'status' => AccountStatus::Active,
            'approved_at' => $account->approved_at ?? now(),
        ]);

        return redirect()
            ->route('admin.accounts.show', $account)
            ->with('success', 'Account reactivated.');
    }
}
