<?php

namespace App\Http\Requests;

use App\Enums\UnitStatus;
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
            collect($this->only(['name', 'floor', 'description']))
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
            'floor' => ['nullable', 'string', 'max:50'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'size_sqm' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'monthly_rent' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', Rule::enum(UnitStatus::class)],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
