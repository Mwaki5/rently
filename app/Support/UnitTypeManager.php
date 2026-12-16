<?php

namespace App\Support;

use App\Enums\UnitStatus;
use App\Models\UnitType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitTypeManager
{
    /**
     * Update a unit type and reprice the vacant units that use it.
     *
     * Occupied units keep the rent their lease was signed at; only units that
     * are still looking for a tenant follow a price change.
     *
     * @param  array{name: string, monthly_rent: mixed, deposit_amount?: mixed, description?: ?string}  $attributes
     */
    public function update(UnitType $unitType, array $attributes): UnitType
    {
        return DB::transaction(function () use ($unitType, $attributes): UnitType {
            $unitType = UnitType::query()->lockForUpdate()->findOrFail($unitType->id);

            $rentChanged = round((float) $unitType->monthly_rent, 2)
                !== round((float) ($attributes['monthly_rent'] ?? 0), 2);

            $unitType->update($attributes);

            if ($rentChanged) {
                $unitType->units()
                    ->where('status', UnitStatus::Vacant)
                    ->update(['monthly_rent' => $unitType->monthly_rent]);
            }

            return $unitType;
        });
    }

    /**
     * Delete a unit type that no unit is using.
     */
    public function delete(UnitType $unitType): void
    {
        DB::transaction(function () use ($unitType): void {
            $unitType = UnitType::query()->lockForUpdate()->findOrFail($unitType->id);

            $units = $unitType->units()->withTrashed()->count();

            if ($units > 0) {
                throw ValidationException::withMessages([
                    'unit_type' => 'This type is used by '.$units.' unit'.($units === 1 ? '' : 's')
                        .'. Change those units to another type first.',
                ]);
            }

            $unitType->delete();
        });
    }
}
