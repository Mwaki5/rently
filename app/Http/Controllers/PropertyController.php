<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\UnitStatus;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Account;
use App\Models\Property;
use App\Support\AuditLogger;
use App\Support\PdfRenderer;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PropertyController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Display a listing of the account's properties.
     */
    public function index(Request $request, Tenancy $tenancy): View
    {
        Gate::authorize('viewAny', Property::class);

        $account = $tenancy->requireAccount();
        $search = $this->searchTerm($request);

        $properties = $this->filteredProperties($account, $search)
            ->latest()
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('properties.index', [
            'account' => $account,
            'properties' => $properties,
            'search' => $search,
        ]);
    }

    /**
     * Download the filtered properties as a PDF report.
     */
    public function report(Request $request, Tenancy $tenancy, PdfRenderer $pdf): Response
    {
        Gate::authorize('viewAny', Property::class);

        $account = $tenancy->requireAccount();
        $search = $this->searchTerm($request);

        return $pdf->propertiesReport(
            $account,
            $this->filteredProperties($account, $search)
                ->latest()
                ->latest('id')
                ->get(),
            $search,
        );
    }

    private function searchTerm(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 100);
    }

    /**
     * @return Builder<Property>
     */
    private function filteredProperties(Account $account, string $search): Builder
    {
        $searchPattern = '%'.mb_strtolower($search).'%';

        return $account->properties()->getQuery()
            ->when($search !== '', function ($query) use ($searchPattern): void {
                $query->where(function ($query) use ($searchPattern): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(address_line) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(city) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(region) LIKE ?', [$searchPattern]);
                });
            })
            ->withCount([
                'units',
                'units as vacant_units_count' => fn ($query) => $query->where('status', UnitStatus::Vacant),
                'units as occupied_units_count' => fn ($query) => $query->where('status', UnitStatus::Occupied),
            ]);
    }

    /**
     * Show the form for creating a property.
     */
    public function create(Tenancy $tenancy): View
    {
        Gate::authorize('create', Property::class);

        return view('properties.create', [
            'account' => $tenancy->requireAccount(),
        ]);
    }

    /**
     * Store a newly created property.
     */
    public function store(StorePropertyRequest $request, Tenancy $tenancy): RedirectResponse
    {
        $property = $tenancy->requireAccount()
            ->properties()
            ->create($request->validated());

        $this->audit->log(
            AuditAction::PropertyCreated,
            (int) $property->account_id,
            "Created property {$property->name}",
            subject: $property,
        );

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Property created.');
    }

    /**
     * Display the property and its units.
     */
    public function show(Property $property, Tenancy $tenancy): View
    {
        Gate::authorize('view', $property);

        $account = $tenancy->requireAccount();

        $property->loadCount([
            'units',
            'units as vacant_units_count' => fn ($query) => $query->where('status', UnitStatus::Vacant),
            'units as occupied_units_count' => fn ($query) => $query->where('status', UnitStatus::Occupied),
        ]);

        $units = $property->units()
            ->with(['unitType', 'activeTenant'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15, ['*'], 'units_page')
            ->withQueryString();

        $unitStats = [
            'total' => $property->units_count,
            'vacant' => $property->vacant_units_count,
            'occupied' => $property->occupied_units_count,
        ];

        return view('properties.show', [
            'account' => $account,
            'property' => $property,
            'unitStats' => $unitStats,
            'units' => $units,
            'unitTypes' => $account->unitTypes()->orderBy('name')->get(),
        ]);
    }

    /**
     * Show the form for editing the property.
     */
    public function edit(Property $property, Tenancy $tenancy): View
    {
        Gate::authorize('update', $property);

        return view('properties.edit', [
            'account' => $tenancy->requireAccount(),
            'property' => $property,
        ]);
    }

    /**
     * Update the property.
     */
    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $property->update($request->validated());

        $this->audit->log(
            AuditAction::PropertyUpdated,
            (int) $property->account_id,
            "Updated property {$property->name}",
            subject: $property,
        );

        return redirect()
            ->route('properties.show', $property)
            ->with('success', 'Property updated.');
    }

    /**
     * Soft delete the property and its units.
     */
    public function destroy(Property $property): RedirectResponse
    {
        Gate::authorize('delete', $property);

        if ($property->tenants()->active()->exists()) {
            return back()->with('error', 'End the active tenancies before deleting this property.');
        }

        DB::transaction(function () use ($property): void {
            $property->units()->delete();
            $property->delete();
        });

        $this->audit->log(
            AuditAction::PropertyDeleted,
            (int) $property->account_id,
            "Deleted property {$property->name}",
            subject: $property,
        );

        return redirect()
            ->route('properties.index')
            ->with('success', 'Property deleted.');
    }
}
