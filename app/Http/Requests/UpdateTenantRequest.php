<?php

namespace App\Http\Requests;

use App\Enums\UnitStatus;
use App\Models\Tenant;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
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
        $email = Str::lower(trim((string) $this->input('email')));
        $idNumber = trim((string) $this->input('id_number'));
        $nextOfKinName = trim((string) $this->input('next_of_kin_name'));
        $nextOfKinPhone = trim((string) $this->input('next_of_kin_phone'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => $email === '' ? null : $email,
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'id_number' => $idNumber === '' ? null : $idNumber,
            'next_of_kin_name' => $nextOfKinName === '' ? null : $nextOfKinName,
            'next_of_kin_phone' => $nextOfKinPhone === '' ? null : PhoneNumber::normalize($nextOfKinPhone),
            'deposit_amount' => $this->input('deposit_amount') === '' ? null : $this->input('deposit_amount'),
            'lease_ends_on' => $this->input('lease_ends_on') === '' ? null : $this->input('lease_ends_on'),
            'notes' => trim((string) $this->input('notes')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tenant = $this->route('tenant');
        $accountId = $this->user()?->account_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:16',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PhoneNumber::isValid($value)) {
                        $fail('Enter a valid phone number with 7 to 15 digits.');
                    }
                },
            ],
            'id_number' => ['nullable', 'string', 'max:50'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_phone' => [
                'nullable',
                'string',
                'max:16',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! PhoneNumber::isValid($value)) {
                        $fail('Enter a valid next of kin phone number with 7 to 15 digits.');
                    }
                },
            ],
            'unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('account_id', $accountId)
                        ->whereNull('deleted_at')
                        ->where(fn (Builder $query) => $query
                            ->where('status', UnitStatus::Vacant->value)
                            ->when(
                                $tenant instanceof Tenant && $tenant->unit_id !== null,
                                fn (Builder $query) => $query->orWhere('id', $tenant->unit_id),
                            ))),
            ],
            'move_in_date' => ['required', 'date'],
            'lease_ends_on' => ['nullable', 'date', 'after_or_equal:move_in_date'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:5000'],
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
            'unit_id.exists' => 'That unit is not vacant in this account.',
        ];
    }
}
