<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\UnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitType>
 */
class UnitTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = fake()->randomElement(['Bedsitter', 'Single Room', '1 Bedroom', '2 Bedroom', 'Shop']);

        return [
            'account_id' => Account::factory(),
            'name' => $label.' '.fake()->unique()->numerify('###'),
            'monthly_rent' => fake()->randomFloat(2, 8000, 80000),
            'deposit_amount' => 0,
            'description' => null,
        ];
    }

    public function forAccount(Account $account): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $account->id,
        ]);
    }

    public function withDeposit(float $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'deposit_amount' => $amount,
        ]);
    }
}
