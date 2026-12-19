<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\MaintenanceStatus;
use App\Http\Requests\StoreMaintenanceRequestRequest;
use App\Http\Requests\UpdateMaintenanceRequestRequest;
use App\Models\Account;
use App\Models\MaintenanceRequest;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\AuditLogger;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceRequestController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Display the account's maintenance requests.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', MaintenanceRequest::class);

        $account = $tenancy->requireAccount();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $status = MaintenanceStatus::tryFrom((string) $request->query('status'));

        $maintenanceRequests = $this->filteredRequests($account, $status, $search)
            ->orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('maintenance-requests.index', [
            'account' => $account,
            'maintenanceRequests' => $maintenanceRequests,
            'status' => $status?->value,
            'search' => $search,
            ...$this->formOptions($account),
        ]);
    }

    /**
     * Show the form for logging a maintenance request.
     */
    public function create(Tenancy $tenancy): View
    {
        Gate::authorize('create', MaintenanceRequest::class);

        $account = $tenancy->requireAccount();

        return view('maintenance-requests.create', [
            'account' => $account,
            ...$this->formOptions($account),
        ]);
    }

    /**
     * Store a newly logged maintenance request.
     */
    public function store(StoreMaintenanceRequestRequest $request, Tenancy $tenancy): RedirectResponse
    {
        $account = $tenancy->requireAccount();
        $attributes = $request->validated();
        $attachment = $request->file('attachment');

        unset($attributes['attachment']);

        $status = MaintenanceStatus::from($attributes['status'] ?? MaintenanceStatus::Open->value);
        $attributes['status'] = $status;
        $attributes['resolved_at'] = $status->isResolved() ? now() : null;

        if ($attachment !== null) {
            $attributes['attachment_path'] = $attachment->store('maintenance-attachments', 'local');
            $attributes['attachment_name'] = $attachment->getClientOriginalName();
        }

        $maintenanceRequest = $account->maintenanceRequests()->create($attributes);

        $this->audit->log(
            AuditAction::MaintenanceRequestCreated,
            $account,
            "Logged maintenance request {$maintenanceRequest->title}",
            subject: $maintenanceRequest,
            properties: [
                'unit' => $maintenanceRequest->unit()->value('name'),
                'priority' => $maintenanceRequest->priority->label(),
            ],
        );

        return redirect()
            ->route('maintenance-requests.index')
            ->with('success', 'Maintenance request logged.');
    }

    /**
     * Show the form for editing a maintenance request.
     */
    public function edit(MaintenanceRequest $maintenanceRequest, Tenancy $tenancy): View
    {
        Gate::authorize('update', $maintenanceRequest);

        $account = $tenancy->requireAccount();

        return view('maintenance-requests.edit', [
            'account' => $account,
            'maintenanceRequest' => $maintenanceRequest,
            ...$this->formOptions($account),
        ]);
    }

    /**
     * Update a maintenance request.
     */
    public function update(UpdateMaintenanceRequestRequest $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $attributes = $request->validated();
        $attachment = $request->file('attachment');
        $removeAttachment = $request->boolean('remove_attachment');

        unset($attributes['attachment'], $attributes['remove_attachment']);

        $status = MaintenanceStatus::from($attributes['status']);

        if ($status->isResolved()) {
            if ($maintenanceRequest->resolved_at === null) {
                $attributes['resolved_at'] = now();
            }
        } else {
            $attributes['resolved_at'] = null;
        }

        $oldAttachmentPath = $maintenanceRequest->attachment_path;
        $newAttachmentPath = null;

        if ($attachment !== null) {
            $newAttachmentPath = $attachment->store('maintenance-attachments', 'local');
            $attributes['attachment_path'] = $newAttachmentPath;
            $attributes['attachment_name'] = $attachment->getClientOriginalName();
        } elseif ($removeAttachment) {
            $attributes['attachment_path'] = null;
            $attributes['attachment_name'] = null;
        }

        $maintenanceRequest->fill($attributes);
        $changedFields = array_keys($maintenanceRequest->getDirty());

        if ($changedFields !== []) {
            $maintenanceRequest->save();

            if ($newAttachmentPath !== null && filled($oldAttachmentPath) && $oldAttachmentPath !== $newAttachmentPath) {
                Storage::disk('local')->delete($oldAttachmentPath);
            } elseif ($newAttachmentPath === null && $removeAttachment && filled($oldAttachmentPath)) {
                Storage::disk('local')->delete($oldAttachmentPath);
            }

            $this->audit->log(
                AuditAction::MaintenanceRequestUpdated,
                (int) $maintenanceRequest->account_id,
                "Updated maintenance request {$maintenanceRequest->title}",
                subject: $maintenanceRequest,
                properties: [
                    'fields' => $changedFields,
                    'status' => $maintenanceRequest->status->label(),
                ],
            );
        }

        return redirect()
            ->route('maintenance-requests.index')
            ->with('success', 'Maintenance request updated.');
    }

    /**
     * Delete a maintenance request and its attachment.
     */
    public function destroy(MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        Gate::authorize('delete', $maintenanceRequest);

        $accountId = (int) $maintenanceRequest->account_id;
        $title = $maintenanceRequest->title;

        if ($maintenanceRequest->hasAttachment()) {
            Storage::disk('local')->delete($maintenanceRequest->attachment_path);
        }

        $maintenanceRequest->delete();

        $this->audit->log(
            AuditAction::MaintenanceRequestDeleted,
            $accountId,
            "Deleted maintenance request {$title}",
            subject: $maintenanceRequest,
        );

        return redirect()
            ->route('maintenance-requests.index')
            ->with('success', 'Maintenance request deleted.');
    }

    /**
     * Download the attachment for a maintenance request.
     */
    public function attachment(MaintenanceRequest $maintenanceRequest): StreamedResponse
    {
        Gate::authorize('view', $maintenanceRequest);

        if (! $maintenanceRequest->hasAttachment()) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($maintenanceRequest->attachment_path)) {
            abort(404);
        }

        return $disk->download(
            $maintenanceRequest->attachment_path,
            $maintenanceRequest->attachment_name ?: 'maintenance-attachment',
        );
    }

    /**
     * @return Builder<MaintenanceRequest>
     */
    private function filteredRequests(Account $account, ?MaintenanceStatus $status, string $search): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->maintenanceRequests()->getQuery()
            ->with(['unit.property', 'tenant'])
            ->when($status !== null, fn ($query) => $query->where('status', $status->value))
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(title) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$searchPattern])
                        ->orWhereHas('unit', fn ($unitQuery) => $unitQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('unit.property', fn ($propertyQuery) => $propertyQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('tenant', fn ($tenantQuery) => $tenantQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]));
                });
            });
    }

    /**
     * @return array{units: Collection<int, Unit>, tenants: Collection<int, Tenant>}
     */
    private function formOptions(Account $account): array
    {
        return [
            'units' => $account->units()
                ->with(['property', 'unitType'])
                ->orderBy('name')
                ->get()
                ->sortBy(fn (Unit $unit): string => $unit->property->name.' '.$unit->name)
                ->values(),
            'tenants' => $account->tenants()
                ->with('unit')
                ->orderBy('name')
                ->get(),
        ];
    }
}
