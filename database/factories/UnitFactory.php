<?php

namespace Database\Factories;

use App\Enums\UnitStatus;
use App\Models\Property;
use App\Models\Unit;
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
            'name' => 'Unit '.fake()->unique()->bothify('##?'),
            'floor' => fake()->optional()->randomElement(['Ground', '1st', '2nd', '3rd']),
            'bedrooms' => fake()->numberBetween(0, 4),
            'bathrooms' => fake()->randomElement([1, 1.5, 2, 2.5, 3]),
            'size_sqm' => fake()->randomFloat(2, 20, 250),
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

    public function forProperty(Property $property): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $property->account_id,
            'property_id' => $property->id,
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
