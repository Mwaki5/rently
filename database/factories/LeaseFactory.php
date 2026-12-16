<?php

namespace Database\Factories;

use App\Enums\LeaseStatus;
use App\Models\Account;
use App\Models\Lease;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\UnitType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lease>
 */
class LeaseFactory extends Factory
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
            'tenant_id' => Tenant::factory(),
            'unit_id' => Unit::factory(),
            'status' => LeaseStatus::Active,
            'starts_on' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'ends_on' => null,
            'ended_on' => null,
            'monthly_rent' => fake()->randomFloat(2, 10000, 120000),
            'deposit_amount' => 0,
            'damage_amount' => 0,
            'damage_notes' => null,
            'deposit_refund_amount' => null,
            'deposit_refunded_on' => null,
            'refund_method' => null,
            'refund_reference' => null,
            'settled_at' => null,
            'notes' => null,
        ];
    }

    public function forTenant(Tenant $tenant): static
    {
        return $this->state(function (array $attributes) use ($tenant): array {
            $unitTypeId = Unit::withoutGlobalScopes()
                ->whereKey($tenant->unit_id)
                ->value('unit_type_id');

            return [
                'account_id' => $tenant->account_id,
                'tenant_id' => $tenant->id,
                'monthly_rent' => UnitType::withoutGlobalScopes()
                    ->whereKey($unitTypeId)
                    ->value('monthly_rent') ?? 0,
            ];
        });
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $unit->account_id,
            'unit_id' => $unit->id,
            'monthly_rent' => UnitType::withoutGlobalScopes()
                ->whereKey($unit->unit_type_id)
                ->value('monthly_rent') ?? 0,
        ]);
    }

    public function withDeposit(float $amount): static
    {
        return $this->state(fn (array $attributes) => [
            'deposit_amount' => $amount,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => LeaseStatus::Ended,
            'ended_on' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
        ]);
    }
}
