<?php

namespace App\Http\Requests;

use App\Models\Property;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof Property
            && ($this->user()?->can('update', $property) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(
            collect($this->only(['name', 'description']))
                ->map(fn (mixed $value): mixed => is_string($value) ? trim($value) : $value)
                ->all()
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $property = $this->route('property');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'name')
                    ->where(fn (Builder $query) => $query
                        ->where('property_id', $property->id)
                        ->whereNull('deleted_at')),
            ],
            'unit_type_id' => [
                'required',
                'integer',
                Rule::exists('unit_types', 'id')
                    ->where('account_id', $this->user()?->account_id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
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
            'unit_type_id.exists' => 'Choose a unit type from this account.',
        ];
    }
}
