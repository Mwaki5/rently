<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    /**
     * Display owner accounts waiting for approval.
     */
    public function index(): View
    {
        $accounts = Account::query()
            ->where('status', AccountStatus::Pending)
            ->with(['users' => fn ($query) => $query
                ->where('role', UserRole::Owner)
                ->orderBy('id')])
            ->oldest()
            ->oldest('id')
            ->paginate(15);

        return view('admin.approvals.index', [
            'accounts' => $accounts,
        ]);
    }
}
