@php
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'maintenance-request-form';
    $maintenanceRequest = $maintenanceRequest ?? null;
    $selectedStatus = $field('status', $maintenanceRequest?->status?->value ?? \App\Enums\MaintenanceStatus::Open->value);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($modal)
        <input type="hidden" name="_modal" value="{{ $modal }}">
    @endif

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-unit'" :value="__('Unit')" required />
            <x-select-input :id="$prefix.'-unit'" name="unit_id" class="mt-1 block w-full" required>
                <option value="">{{ __('Select a unit') }}</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}" @selected((string) $field('unit_id', $maintenanceRequest?->unit_id ?? '') === (string) $unit->id)>
                        {{ $unit->property?->name }} · {{ $unit->name }}@if ($unit->unitType) ({{ $unit->unitType->name }})@endif
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('unit_id')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-tenant'" :value="__('Tenant (optional)')" />
            <x-select-input :id="$prefix.'-tenant'" name="tenant_id" class="mt-1 block w-full">
                <option value="">{{ __('No specific tenant') }}</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((string) $field('tenant_id', $maintenanceRequest?->tenant_id ?? '') === (string) $tenant->id)>
                        {{ $tenant->name }}@if ($tenant->unit) · {{ $tenant->unit->name }}@endif
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('tenant_id')" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label :for="$prefix.'-title'" :value="__('Title')" required />
            <x-text-input :id="$prefix.'-title'" name="title" type="text" class="mt-1 block w-full" :value="$field('title', $maintenanceRequest?->title)" maxlength="255" required placeholder="{{ __('e.g. Leaking kitchen tap') }}" />
            <x-input-error class="mt-2" :messages="$fieldErrors('title')" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label :for="$prefix.'-description'" :value="__('Description')" required />
            <x-textarea-input :id="$prefix.'-description'" name="description" class="mt-1 block w-full" rows="4" required>{{ $field('description', $maintenanceRequest?->description) }}</x-textarea-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('description')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-priority'" :value="__('Priority')" required />
            <x-select-input :id="$prefix.'-priority'" name="priority" class="mt-1 block w-full" required>
                @foreach (\App\Enums\MaintenancePriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected($field('priority', $maintenanceRequest?->priority?->value ?? \App\Enums\MaintenancePriority::Medium->value) === $priority->value)>
                        {{ $priority->label() }}
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('priority')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-status'" :value="__('Status')" required />
            <x-select-input :id="$prefix.'-status'" name="status" class="mt-1 block w-full" required>
                @foreach (\App\Enums\MaintenanceStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('status')" />
        </div>

        <div class="sm:col-span-2">
            <x-input-label :for="$prefix.'-attachment'" :value="$maintenanceRequest?->hasAttachment() ? __('Replace attachment') : __('Attachment (optional)')" />
            <input
                id="{{ $prefix }}-attachment"
                name="attachment"
                type="file"
                accept="image/jpeg,image/png,image/webp,application/pdf"
                class="mt-1 block w-full rounded-md border border-gray-300 text-sm text-slate-600 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:file:bg-gray-800 dark:file:text-gray-200"
            >
            <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ __('JPG, PNG, WebP or PDF up to 5 MB.') }}</p>
            <x-input-error class="mt-2" :messages="$fieldErrors('attachment')" />

            @if ($maintenanceRequest?->hasAttachment())
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2 text-sm dark:bg-gray-800/60">
                    <a href="{{ route('maintenance-requests.attachment', $maintenanceRequest) }}" class="truncate font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        {{ $maintenanceRequest->attachment_name ?: __('Current attachment') }}
                    </a>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-gray-400">
                        <input type="checkbox" name="remove_attachment" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900" @checked($field('remove_attachment'))>
                        {{ __('Remove attachment') }}
                    </label>
                </div>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
        <x-primary-button>{{ $submitLabel }}</x-primary-button>

        @if ($modal)
            <button type="button" x-on:click="$dispatch('close-modal', @js($modal))" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </button>
        @else
            <a href="{{ route('maintenance-requests.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </a>
        @endif
    </div>
</form>
