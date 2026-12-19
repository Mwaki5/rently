<?php

namespace App\Http\Controllers;

use App\Enums\UnitStatus;
use App\Http\Requests\EndTenantRequest;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateTenantRequest;
use App\Models\Account;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use App\Support\TenantLifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TenantController extends Controller
{
    public function __construct(private readonly TenantLifecycle $lifecycle) {}

    /**
     * Display the account's tenants.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Tenant::class);

        $account = $tenancy->requireAccount();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $tenants = $this->filteredTenants($account, $search)
            ->orderBy('status')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $allUnits = $account->units()
            ->with(['property', 'unitType'])
            ->get()
            ->sortBy(fn (Unit $unit): string => $unit->property->name.' '.$unit->name)
            ->values();

        $vacantUnits = $allUnits
            ->filter(fn (Unit $unit): bool => $unit->status === UnitStatus::Vacant)
            ->values();

        $unitChoices = $tenants->getCollection()
            ->mapWithKeys(fn (Tenant $tenant): array => [
                $tenant->id => $allUnits
                    ->filter(fn (Unit $unit): bool => $unit->status === UnitStatus::Vacant
                        || $unit->id === $tenant->unit_id)
                    ->values(),
            ]);

        return view('tenants.index', [
            'account' => $account,
            'tenants' => $tenants,
            'search' => $search,
            'units' => $vacantUnits,
            'unitChoices' => $unitChoices,
        ]);
    }

    /**
     * Download the filtered tenants as a PDF report.
     */
    public function report(Request $request, Tenancy $tenancy, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Tenant::class);

        $account = $tenancy->requireAccount();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $tenants = $this->filteredTenants($account, $search)
            ->orderBy('status')
            ->orderBy('name')
            ->get();

        return $pdf->tenantsReport($account, $tenants, $search);
    }

    /**
     * @return Builder<Tenant>
     */
    private function filteredTenants(Account $account, string $search): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->tenants()->getQuery()
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(tenants.name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(phone) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(id_number) LIKE ?', [$searchPattern]);
                });
            })
            ->with(['unit.property', 'unit.unitType', 'activeLease.depositInvoice', 'latestLease']);
    }

    /**
     * Show the form for creating a tenant.
     */
    public function create(Tenancy $tenancy): View
    {
        Gate::authorize('create', Tenant::class);

        $account = $tenancy->requireAccount();

        return view('tenants.create', [
            'account' => $account,
            'units' => $this->availableUnits($account),
        ]);
    }

    /**
     * Store a newly created tenant.
     */
    public function store(StoreTenantRequest $request, Tenancy $tenancy): RedirectResponse
    {
        $attributes = $request->validated();
        $this->lifecycle->create($tenancy->requireAccount(), $attributes);

        $message = filled($attributes['unit_id'] ?? null)
            ? 'Tenant added and lease started. Initial invoices were issued.'
            : 'Tenant added.';

        return redirect()
            ->route('tenants.index')
            ->with('success', $message);
    }

    /**
     * Display one tenant with their profile, unit and occupancy history.
     */
    public function show(Tenant $tenant, Tenancy $tenancy): View
    {
        Gate::authorize('view', $tenant);

        $tenant->load([
            'unit.property',
            'unit.unitType',
            'leases' => fn ($query) => $query
                ->with(['unit.property', 'unit.unitType', 'depositInvoice'])
                ->orderByDesc('starts_on')
                ->orderByDesc('id'),
        ]);

        return view('tenants.show', [
            'account' => $tenancy->requireAccount(),
            'tenant' => $tenant,
            'leases' => $tenant->leases,
            'maintenanceRequests' => $tenant->maintenanceRequests()
                ->with('unit')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Show the form for editing the tenant.
     */
    public function edit(Tenant $tenant, Tenancy $tenancy): View
    {
        Gate::authorize('update', $tenant);

        $account = $tenancy->requireAccount();
        $tenant->load(['activeLease', 'unit.unitType']);

        return view('tenants.edit', [
            'account' => $account,
            'tenant' => $tenant,
            'units' => $this->availableUnits(
                $account,
                array_filter([$tenant->unit_id]),
            ),
        ]);
    }

    /**
     * Update the tenant.
     */
    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->lifecycle->update($tenant, $request->validated());

        return redirect()
            ->route('tenants.index')
            ->with('success', 'Tenant updated.');
    }

    /**
     * End the tenancy and release the unit.
     */
    public function end(EndTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->lifecycle->end(
            $tenant,
            $request->date('move_out_date'),
            $request->settlement(),
        );

        return redirect()
            ->route('tenants.index')
            ->with('success', 'Tenancy ended.');
    }

    /**
     * Soft delete the tenant.
     */
    public function destroy(Tenant $tenant): RedirectResponse
    {
        Gate::authorize('delete', $tenant);

        try {
            $this->lifecycle->delete($tenant);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('tenants.index')
                ->with('error', $exception->validator->errors()->first('tenant'));
        }

        return redirect()
            ->route('tenants.index')
            ->with('success', 'Tenant deleted.');
    }

    /**
     * Units that can be assigned, including a tenant's current unit.
     *
     * @param  array<int, int>  $includeUnitIds
     * @return Collection<int, Unit>
     */
    private function availableUnits(Account $account, array $includeUnitIds = []): Collection
    {
        return $account->units()
            ->with(['property', 'unitType'])
            ->where(function ($query) use ($includeUnitIds): void {
                $query->where('status', UnitStatus::Vacant);

                if ($includeUnitIds !== []) {
                    $query->orWhereIn('id', $includeUnitIds);
                }
            })
            ->get()
            ->sortBy(fn ($unit): string => $unit->property->name.' '.$unit->name)
            ->values();
    }
}
