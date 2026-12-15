<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $serial = fake()->unique()->numberBetween(1, 999999);

        return [
            'account_id' => Account::factory(),
            'lease_id' => Lease::factory(),
            'tenant_id' => Tenant::factory(),
            'serial' => $serial,
            'number' => 'INV-'.str_pad((string) $serial, 4, '0', STR_PAD_LEFT),
            'type' => InvoiceType::Rent,
            'status' => InvoiceStatus::Issued,
            'issued_on' => today()->toDateString(),
            'due_on' => today()->toDateString(),
            'period_start' => null,
            'period_end' => null,
            'total_amount' => fake()->randomFloat(2, 10000, 120000),
            'amount_paid' => 0,
            'voided_at' => null,
            'void_reason' => null,
            'notes' => null,
        ];
    }

    public function forLease(Lease $lease): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $lease->account_id,
            'lease_id' => $lease->id,
            'tenant_id' => $lease->tenant_id,
        ]);
    }

    public function deposit(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InvoiceType::Deposit,
        ]);
    }

    public function rent(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => InvoiceType::Rent,
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Partial,
            'amount_paid' => round(((float) $attributes['total_amount']) / 2, 2),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Paid,
            'amount_paid' => $attributes['total_amount'],
        ]);
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Void,
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
    }
}
