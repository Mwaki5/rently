<?php

namespace App\Http\Requests;

use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Models\MaintenanceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $maintenanceRequest = $this->route('maintenanceRequest');

        return $maintenanceRequest instanceof MaintenanceRequest
            && ($this->user()?->can('update', $maintenanceRequest) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $tenantId = $this->input('tenant_id');

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
            'tenant_id' => $tenantId === '' ? null : $tenantId,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $accountId = $this->user()?->account_id;

        return [
            'unit_id' => [
                'required',
                'integer',
                Rule::exists('units', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('account_id', $accountId)
                        ->whereNull('deleted_at')),
            ],
            'tenant_id' => [
                'nullable',
                'integer',
                Rule::exists('tenants', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('account_id', $accountId)
                        ->whereNull('deleted_at')),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['required', Rule::enum(MaintenancePriority::class)],
            'status' => ['required', Rule::enum(MaintenanceStatus::class)],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_attachment' => ['nullable', 'boolean'],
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
            'unit_id.exists' => 'That unit does not belong to this account.',
            'tenant_id.exists' => 'That tenant does not belong to this account.',
        ];
    }
}
