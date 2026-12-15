<?php

namespace Database\Factories;

use App\Enums\InvoiceType;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceLine>
 */
class InvoiceLineFactory extends Factory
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
            'invoice_id' => Invoice::factory(),
            'type' => InvoiceType::Rent,
            'description' => 'Monthly rent',
            'amount' => fake()->randomFloat(2, 10000, 120000),
        ];
    }

    public function forInvoice(Invoice $invoice): static
    {
        return $this->state(fn (array $attributes) => [
            'account_id' => $invoice->account_id,
            'invoice_id' => $invoice->id,
            'type' => $invoice->type,
            'amount' => $invoice->total_amount,
        ]);
    }
}
