<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Account;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use App\Support\AuditLogger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class UnitController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Display every unit in the account.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Unit::class);

        $account = $tenancy->requireAccount();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $units = $this->filteredUnits($account, $search)
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('units.index', [
            'account' => $account,
            'units' => $units,
            'search' => $search,
            'properties' => $account->properties()->orderBy('name')->get(),
            'unitTypes' => $account->unitTypes()->orderBy('name')->get(),
        ]);
    }

    /**
     * Download the filtered units as a PDF report.
     */
    public function report(Request $request, Tenancy $tenancy, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Unit::class);

        $account = $tenancy->requireAccount();
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        return $pdf->unitsReport(
            $account,
            $this->filteredUnits($account, $search)
                ->latest()
                ->latest('id')
                ->get(),
            $search,
        );
    }

    /**
     * @return Builder<Unit>
     */
    private function filteredUnits(Account $account, string $search): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->units()->getQuery()
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(units.name) LIKE ?', [$searchPattern])
                        ->orWhereHas('property', fn ($propertyQuery) => $propertyQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('unitType', fn ($typeQuery) => $typeQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]))
                        ->orWhereHas('activeTenant', fn ($tenantQuery) => $tenantQuery
                            ->whereRaw('LOWER(name) LIKE ?', [$searchPattern]));
                });
            })
            ->with(['property', 'unitType', 'activeTenant']);
    }

    /**
     * Show the form for creating a unit.
     */
    public function create(Property $property, Tenancy $tenancy): View
    {
        Gate::authorize('update', $property);

        $account = $tenancy->requireAccount();

        return view('units.create', [
            'account' => $account,
            'property' => $property,
            'unitTypes' => $account->unitTypes()->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created unit.
     *
     * The rent always comes from the selected unit type, so the two can never
     * drift apart.
     */
    public function store(StoreUnitRequest $request, Property $property): RedirectResponse
    {
        $this->createUnit($request, $property);

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit added.');
    }

    /**
     * Store a unit from the account-wide units page.
     */
    public function storeFromIndex(StoreUnitRequest $request): RedirectResponse
    {
        $property = Property::query()->findOrFail($request->validated('property_id'));

        $this->createUnit($request, $property);

        return redirect()
            ->route('units.index')
            ->with('success', 'Unit added.');
    }

    private function createUnit(StoreUnitRequest $request, Property $property): Unit
    {
        $type = UnitType::query()->findOrFail($request->validated('unit_type_id'));

        $unit = $property->units()->create([
            'account_id' => $property->account_id,
            'name' => $request->validated('name'),
            'unit_type_id' => $type->id,
            'monthly_rent' => $type->monthly_rent,
            'description' => $request->validated('description'),
        ]);

        $this->audit->log(
            AuditAction::UnitCreated,
            (int) $property->account_id,
            "Created unit {$unit->name} in {$property->name}",
            subject: $unit,
        );

        return $unit;
    }

    /**
     * Show the form for editing the unit.
     */
    public function edit(Property $property, Unit $unit, Tenancy $tenancy): View
    {
        Gate::authorize('update', $unit);

        $account = $tenancy->requireAccount();

        return view('units.edit', [
            'account' => $account,
            'property' => $property,
            'unit' => $unit,
            'unitTypes' => $account->unitTypes()->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the unit.
     */
    public function update(UpdateUnitRequest $request, Property $property, Unit $unit): RedirectResponse
    {
        $type = UnitType::query()->findOrFail($request->validated('unit_type_id'));

        $attributes = [
            'name' => $request->validated('name'),
            'unit_type_id' => $type->id,
            'status' => $request->validated('status'),
            'description' => $request->validated('description'),
        ];

        if ($unit->unit_type_id !== $type->id) {
            $attributes['monthly_rent'] = $type->monthly_rent;
        }

        $unit->update($attributes);

        $this->audit->log(
            AuditAction::UnitUpdated,
            (int) $unit->account_id,
            "Updated unit {$unit->name}",
            subject: $unit,
        );

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit updated.');
    }

    /**
     * Soft delete the unit.
     */
    public function destroy(Property $property, Unit $unit): RedirectResponse
    {
        Gate::authorize('delete', $unit);

        if ($unit->activeTenant()->exists()) {
            return back()->with('error', 'End the active tenancy before deleting this unit.');
        }

        $unit->delete();

        $this->audit->log(
            AuditAction::UnitDeleted,
            (int) $unit->account_id,
            "Deleted unit {$unit->name}",
            subject: $unit,
        );

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit deleted.');
    }
}
