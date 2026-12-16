<?php

namespace Database\Factories;

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\Unit;
use App\Models\UnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'unit_type_id' => null,
            'name' => 'Unit '.fake()->unique()->bothify('##?'),
            'monthly_rent' => fake()->randomFloat(2, 5000, 150000),
            'status' => UnitStatus::Vacant,
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Unit $unit): void {
            if ($unit->account_id !== null || $unit->property_id === null) {
                return;
            }

            $unit->account_id = Property::withoutGlobalScopes()
                ->whereKey($unit->property_id)
                ->value('account_id');
        });
    }

    /**
     * Attach the unit to a property, creating a matching unit type when none is
     * supplied.
     */
    public function forProperty(Property $property): static
    {
        return $this->state(function (array $attributes) use ($property): array {
            $unitTypeId = $attributes['unit_type_id'] ?? null;
            $monthlyRent = $attributes['monthly_rent'] ?? null;

            if ($unitTypeId === null) {
                $type = UnitType::factory()->create([
                    'account_id' => $property->account_id,
                    'monthly_rent' => $monthlyRent ?? fake()->randomFloat(2, 5000, 150000),
                ]);

                $unitTypeId = $type->id;
                $monthlyRent = $type->monthly_rent;
            }

            return [
                'account_id' => $property->account_id,
                'property_id' => $property->id,
                'unit_type_id' => $unitTypeId,
                'monthly_rent' => $monthlyRent,
            ];
        });
    }

    public function ofType(UnitType $unitType): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $unitType->account_id,
            'unit_type_id' => $unitType->id,
            'monthly_rent' => $unitType->monthly_rent,
        ]);
    }

    public function occupied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UnitStatus::Occupied,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UnitStatus::Reserved,
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UnitStatus::Maintenance,
        ]);
    }
}
