<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Payment::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference' => trim((string) $this->input('reference')) ?: null,
            'notes' => trim((string) $this->input('notes')) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => [
                'required',
                'integer',
                Rule::exists('tenants', 'id')
                    ->where('account_id', $this->user()?->account_id)
                    ->whereNull('deleted_at'),
            ],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Attributes passed to the payment ledger.
     *
     * @return array{amount: mixed, paid_on: mixed, method: mixed, reference: ?string, notes: ?string}
     */
    public function paymentAttributes(): array
    {
        return [
            'amount' => $this->validated('amount'),
            'paid_on' => $this->validated('paid_on'),
            'method' => $this->validated('method'),
            'reference' => $this->validated('reference'),
            'notes' => $this->validated('notes'),
        ];
    }
}
