<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Models\Unit;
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

        if ($property instanceof Property) {
            return $this->user()?->can('update', $property) ?? false;
        }

        return $this->user()?->can('create', Unit::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $property = $this->route('property');

        $normalizedInput = collect($this->only(['name', 'description']))
            ->map(fn (mixed $value): mixed => is_string($value) ? trim($value) : $value)
            ->all();

        if ($property instanceof Property) {
            $normalizedInput['property_id'] = $property->id;
        }

        $this->merge($normalizedInput);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $property = $this->route('property');
        $propertyId = $property instanceof Property
            ? $property->id
            : (int) $this->input('property_id');

        return [
            'property_id' => [
                'required',
                'integer',
                Rule::exists('properties', 'id')
                    ->where('account_id', $this->user()?->account_id)
                    ->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units', 'name')
                    ->where(fn (Builder $query) => $query
                        ->where('property_id', $propertyId)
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
            'property_id.exists' => 'Choose a property from this account.',
            'unit_type_id.exists' => 'Choose a unit type from this account.',
        ];
    }
}
