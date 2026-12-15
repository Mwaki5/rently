<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Models\Account;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'unit_id' => null,
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->e164PhoneNumber(),
            'id_number' => fake()->optional()->numerify('########'),
            'next_of_kin_name' => fake()->optional()->name(),
            'next_of_kin_phone' => fake()->optional()->e164PhoneNumber(),
            'status' => TenantStatus::Active,
            'move_in_date' => fake()->dateTimeBetween('-2 years', 'now'),
            'move_out_date' => null,
            'monthly_rent' => fake()->randomFloat(2, 5000, 150000),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function forAccount(Account $account): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $account->id,
        ]);
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $unit->account_id,
            'unit_id' => $unit->id,
            'monthly_rent' => $unit->monthly_rent,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantStatus::Ended,
            'move_out_date' => fake()->dateTimeBetween('-1 year', 'now'),
        ]);
    }
}
