<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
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
            'name' => fake()->company().' Apartments',
            'address_line' => fake()->streetAddress(),
            'city' => fake()->city(),
            'region' => fake()->city(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
