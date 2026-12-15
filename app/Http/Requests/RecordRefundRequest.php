<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Lease;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordRefundRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $lease = $this->route('lease');

        return $lease instanceof Lease
            && ($this->user()?->can('refund', $lease) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'refund_reference' => trim((string) $this->input('refund_reference')) ?: null,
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
            'refunded_on' => ['required', 'date', 'before_or_equal:today'],
            'refund_method' => ['required', Rule::enum(PaymentMethod::class)],
            'refund_reference' => ['nullable', 'string', 'max:255'],
        ];
    }
}
