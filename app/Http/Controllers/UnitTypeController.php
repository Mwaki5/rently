<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitTypeRequest;
use App\Http\Requests\UpdateUnitTypeRequest;
use App\Models\UnitType;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use App\Support\UnitTypeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class UnitTypeController extends Controller
{
    public function __construct(private readonly Tenancy $tenancy) {}

    /**
     * Display the account's unit types.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', UnitType::class);

        $account = $this->tenancy->requireAccount();

        return view('unit-types.index', [
            'account' => $account,
            'types' => $account->unitTypes()
                ->withCount('units')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    /**
     * Download the account's unit types as a PDF report.
     */
    public function report(PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', UnitType::class);

        $account = $this->tenancy->requireAccount();

        $unitTypes = $account->unitTypes()
            ->withCount('units')
            ->orderBy('name')
            ->get();

        return $pdf->unitTypesReport($account, $unitTypes);
    }

    /**
     * Store a new unit type.
     */
    public function store(StoreUnitTypeRequest $request): RedirectResponse
    {
        $this->tenancy->requireAccount()
            ->unitTypes()
            ->create($request->validated());

        return redirect()
            ->route('unit-types.index')
            ->with('success', 'Unit type created.');
    }

    /**
     * Update the unit type and reprice its vacant units.
     */
    public function update(UpdateUnitTypeRequest $request, UnitType $unitType, UnitTypeManager $manager): RedirectResponse
    {
        $manager->update($unitType, $request->validated());

        return redirect()
            ->route('unit-types.index')
            ->with('success', 'Unit type updated.');
    }

    /**
     * Delete a unit type that no unit is using.
     */
    public function destroy(UnitType $unitType, UnitTypeManager $manager): RedirectResponse
    {
        Gate::authorize('delete', $unitType);

        try {
            $manager->delete($unitType);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('unit-types.index')
                ->with('error', $exception->validator->errors()->first('unit_type'));
        }

        return redirect()
            ->route('unit-types.index')
            ->with('success', 'Unit type deleted.');
    }
}
