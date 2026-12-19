<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Activity;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display audit activity across every account on the platform.
     */
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $action = AuditAction::tryFrom((string) $request->query('action'));
        $accountId = filter_var($request->query('account_id'), FILTER_VALIDATE_INT) ?: null;
        $from = $this->validDate($request, 'from');
        $to = $this->validDate($request, 'to');
        $searchPattern = '%'.mb_strtolower($search).'%';

        $activities = Activity::query()
            ->with('account')
            ->when($action !== null, fn ($query) => $query->where('event', $action->value))
            ->when($accountId !== null, fn ($query) => $query->where('account_id', $accountId))
            ->when($from !== null, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(description) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(event) LIKE ?', [$searchPattern])
                        ->orWhereHas('account', fn ($accountQuery) => $accountQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'activities' => $activities,
            'search' => $search,
            'action' => $action?->value,
            'accountId' => $accountId,
            'from' => $from,
            'to' => $to,
            'actions' => AuditAction::cases(),
            'accounts' => Account::query()->orderBy('name')->get(['id', 'name']),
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
