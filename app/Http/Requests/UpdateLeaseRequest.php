<?php

namespace App\Http\Requests;

use App\Models\Lease;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLeaseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $lease = $this->route('lease');

        return $lease instanceof Lease
            && ($this->user()?->can('update', $lease) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ends_on' => $this->input('ends_on') === '' ? null : $this->input('ends_on'),
            'deposit_amount' => $this->input('deposit_amount') === '' ? 0 : $this->input('deposit_amount'),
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
        /** @var Lease $lease */
        $lease = $this->route('lease');

        return [
            'monthly_rent' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:'.$lease->starts_on->toDateString()],
            'deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
