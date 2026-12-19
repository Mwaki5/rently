<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Support\Tenancy;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display the account's audit log.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        $account = $tenancy->requireAccount();
        $action = AuditAction::tryFrom((string) $request->query('action'));
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');

        $activities = $account->activities()
            ->when($action !== null, fn ($query) => $query->where('event', $action->value))
            ->when($from !== null, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit-logs.index', [
            'account' => $account,
            'activities' => $activities,
            'actions' => AuditAction::cases(),
            'action' => $action?->value,
            'from' => $from,
            'to' => $to,
        ]);
    }

    /**
     * Accept only strict YYYY-MM-DD dates; anything else is ignored.
     */
    private function validDate(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
