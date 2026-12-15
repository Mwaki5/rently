<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Tenant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EndTenantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $tenant = $this->route('tenant');

        return $tenant instanceof Tenant
            && ($this->user()?->can('update', $tenant) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'refund_now' => $this->boolean('refund_now'),
            'damage_amount' => $this->input('damage_amount') === '' ? 0 : $this->input('damage_amount'),
            'refund_reference' => trim((string) $this->input('refund_reference')) ?: null,
            'damage_notes' => trim((string) $this->input('damage_notes')) ?: null,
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
            'move_out_date' => ['nullable', 'date', 'before_or_equal:today'],
            'damage_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'damage_notes' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn (): bool => (float) $this->input('damage_amount', 0) > 0)],
            'refund_now' => ['boolean'],
            'refunded_on' => ['nullable', 'date', 'before_or_equal:today', Rule::requiredIf(fn (): bool => $this->boolean('refund_now'))],
            'refund_method' => ['nullable', Rule::enum(PaymentMethod::class), Rule::requiredIf(fn (): bool => $this->boolean('refund_now'))],
            'refund_reference' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The settlement payload passed to the tenancy service.
     *
     * @return array{damage_amount: mixed, damage_notes: ?string, refund_now: bool, refunded_on: mixed, refund_method: mixed, refund_reference: ?string}
     */
    public function settlement(): array
    {
        $validated = $this->validated();

        return [
            'damage_amount' => $validated['damage_amount'] ?? 0,
            'damage_notes' => $validated['damage_notes'] ?? null,
            'refund_now' => (bool) ($validated['refund_now'] ?? false),
            'refunded_on' => $validated['refunded_on'] ?? null,
            'refund_method' => $validated['refund_method'] ?? null,
            'refund_reference' => $validated['refund_reference'] ?? null,
        ];
    }
}
