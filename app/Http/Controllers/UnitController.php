<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Property;
use App\Models\Unit;
use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UnitController extends Controller
{
    /**
     * Display every unit in the account.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Unit::class);

        $account = $tenancy->requireAccount();

        $units = $account->units()
            ->with(['property', 'activeTenant'])
            ->latest()
            ->latest('id')
            ->paginate(12);

        return view('units.index', [
            'account' => $account,
            'units' => $units,
        ]);
    }

    /**
     * Show the form for creating a unit.
     */
    public function create(Property $property, Tenancy $tenancy): View
    {
        Gate::authorize('update', $property);

        return view('units.create', [
            'account' => $tenancy->requireAccount(),
            'property' => $property,
        ]);
    }

    /**
     * Store a newly created unit.
     */
    public function store(StoreUnitRequest $request, Property $property): RedirectResponse
    {
        $property->units()->create([
            ...$request->validated(),
            'account_id' => $property->account_id,
        ]);

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit added.');
    }

    /**
     * Show the form for editing the unit.
     */
    public function edit(Property $property, Unit $unit, Tenancy $tenancy): View
    {
        Gate::authorize('update', $unit);

        return view('units.edit', [
            'account' => $tenancy->requireAccount(),
            'property' => $property,
            'unit' => $unit,
        ]);
    }

    /**
     * Update the unit.
     */
    public function update(UpdateUnitRequest $request, Property $property, Unit $unit): RedirectResponse
    {
        $unit->update($request->validated());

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

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Unit deleted.');
    }
}
