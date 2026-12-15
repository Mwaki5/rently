<?php

namespace Database\Factories;

use App\Enums\PaymentChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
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
            'invoice_id' => Invoice::factory(),
            'serial' => $serial,
            'number' => 'RCT-'.str_pad((string) $serial, 4, '0', STR_PAD_LEFT),
            'amount' => fake()->randomFloat(2, 1000, 50000),
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Mpesa,
            'channel' => PaymentChannel::Manual,
            'status' => PaymentStatus::Settled,
            'reference' => fake()->optional()->bothify('MPESA-####'),
            'provider' => null,
            'provider_reference' => null,
            'payload' => null,
            'failure_reason' => null,
            'notes' => null,
            'confirmed_at' => now(),
            'voided_at' => null,
            'void_reason' => null,
        ];
    }

    public function via(PaymentChannel $channel): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => $channel,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => PaymentChannel::Mpesa,
            'status' => PaymentStatus::Pending,
            'method' => PaymentMethod::Mpesa,
            'provider' => 'daraja',
            'provider_reference' => fake()->unique()->bothify('ws_CO_########'),
            'confirmed_at' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => PaymentChannel::Mpesa,
            'status' => PaymentStatus::Failed,
            'method' => PaymentMethod::Mpesa,
            'provider' => 'daraja',
            'confirmed_at' => null,
            'failure_reason' => 'Request cancelled by the payer.',
        ]);
    }

    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $invoice->account_id,
            'invoice_id' => $invoice->id,
            'amount' => $attributes['amount'] ?? $invoice->balance(),
        ]);
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
    }
}
