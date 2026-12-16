<?php

namespace App\Http\Requests;

use App\Models\UnitType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $unitType = $this->route('unitType');

        return $unitType instanceof UnitType
            && ($this->user()?->can('update', $unitType) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'deposit_amount' => $this->input('deposit_amount') === null || $this->input('deposit_amount') === '' ? 0 : $this->input('deposit_amount'),
            'description' => trim((string) $this->input('description')) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $unitType = $this->route('unitType');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('unit_types', 'name')
                    ->ignore($unitType)
                    ->where(fn (Builder $query) => $query->where('account_id', $this->user()?->account_id)),
            ],
            'monthly_rent' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'You already have a unit type with this name.',
        ];
    }
}
