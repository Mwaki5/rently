<?php

namespace Database\Factories;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\Account;
use App\Models\MaintenanceRequest;
use App\Models\Tenant;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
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
            'unit_id' => Unit::factory(),
            'tenant_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => MaintenancePriority::Medium,
            'status' => MaintenanceStatus::Open,
            'attachment_path' => null,
            'attachment_name' => null,
            'resolved_at' => null,
        ];
    }

    public function forAccount(Account $account): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_id' => $account->id,
        ]);
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_id' => $unit->account_id,
            'unit_id' => $unit->id,
        ]);
    }

    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_id' => $tenant->account_id,
            'tenant_id' => $tenant->id,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MaintenanceStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }
}
