<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => AccountType::Individual,
            'name' => fake()->name(),
            'currency' => config('app.currency', 'KES'),
            'status' => AccountStatus::Active,
            'approved_at' => now(),
        ];
    }

    public function organisation(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AccountType::Organisation,
            'name' => fake()->company(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Pending,
            'approved_at' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Suspended,
        ]);
    }
}
