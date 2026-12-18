<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;

class AccountStatusController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Approve a pending account.
     */
    public function approve(Account $account): RedirectResponse
    {
        $account->update([
            'status' => AccountStatus::Active,
            'approved_at' => $account->approved_at ?? now(),
        ]);

        $this->audit->log(
            AuditAction::AccountApproved,
            $account,
            "Approved account {$account->name}",
            subject: $account,
        );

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

        $this->audit->log(
            AuditAction::AccountSuspended,
            $account,
            "Suspended account {$account->name}",
            subject: $account,
        );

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

        $this->audit->log(
            AuditAction::AccountReactivated,
            $account,
            "Reactivated account {$account->name}",
            subject: $account,
        );

        return redirect()
            ->route('admin.accounts.show', $account)
            ->with('success', 'Account reactivated.');
    }
}
