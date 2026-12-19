<?php

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateAccountSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isOwner() === true && $user->account_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $email = Str::lower(trim((string) $this->input('email')));
        $address = trim((string) $this->input('address'));
        $registrationNumber = trim((string) $this->input('registration_number'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => $email === '' ? null : $email,
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'address' => $address === '' ? null : $address,
            'registration_number' => $registrationNumber === '' ? null : $registrationNumber,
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:16',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (filled($value) && (! is_string($value) || ! PhoneNumber::isValid($value))) {
                        $fail('Enter a valid phone number with 7 to 15 digits.');
                    }
                },
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }
}
