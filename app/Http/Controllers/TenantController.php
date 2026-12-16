<?php

namespace App\Http\Controllers;

use App\Enums\UnitStatus;
use App\Http\Requests\EndTenantRequest;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateTenantRequest;
use App\Models\Account;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\Tenancy;
use App\Support\TenantLifecycle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(private readonly TenantLifecycle $lifecycle) {}

    /**
     * Display the account's tenants.
     */
    public function index(Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Tenant::class);

        $account = $tenancy->requireAccount();

        $tenants = $account->tenants()
            ->with(['unit.property', 'unit.unitType', 'activeLease.depositInvoice', 'latestLease'])
            ->orderBy('status')
            ->orderBy('name')
            ->paginate(15);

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
            'units' => $vacantUnits,
            'unitChoices' => $unitChoices,
        ]);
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
        $this->lifecycle->create($tenancy->requireAccount(), $request->validated());

        return redirect()
            ->route('tenants.index')
            ->with('success', 'Tenant added.');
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
