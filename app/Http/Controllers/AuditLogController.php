<?php

namespace App\Http\Controllers;

use App\Support\Tenancy;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display the account's audit log.
     */
    public function index(Tenancy $tenancy): View
    {
        $account = $tenancy->requireAccount();

        $activities = $account->activities()
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit-logs.index', [
            'account' => $account,
            'activities' => $activities,
        ]);
    }
}
