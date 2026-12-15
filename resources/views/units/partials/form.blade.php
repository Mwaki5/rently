@php
    $statuses = \App\Enums\UnitStatus::cases();
    $types = \App\Enums\UnitType::cases();
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'unit-form';

@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($formKey)
        <input type="hidden" name="_modal" value="{{ $formKey }}">
    @endif

    <div>
        <x-input-label :for="$prefix.'-name'" :value="__('Unit name')" required />
        <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $unit->name ?? '')" required placeholder="{{ __('e.g. A1, Ground floor left') }}" />
        <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-unit_type'" :value="__('Unit type')" required />
            <x-select-input :id="$prefix.'-unit_type'" name="unit_type" class="mt-1 block w-full" required>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($field('unit_type', $unit?->unit_type?->value ?? \App\Enums\UnitType::Other->value) === $type->value)>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('unit_type')" />
        </div>

        @if ($unit)
            <div>
                <x-input-label :for="$prefix.'-status'" :value="__('Status')" required />
                <x-select-input :id="$prefix.'-status'" name="status" class="mt-1 block w-full" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($field('status', $unit->status->value) === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </x-select-input>
                <x-input-error class="mt-2" :messages="$fieldErrors('status')" />
            </div>
        @endif

        <div>
            <x-input-label :for="$prefix.'-monthly-rent'" :value="__('Monthly rent (:currency)', ['currency' => $account->currency])" required />
            <x-text-input :id="$prefix.'-monthly-rent'" name="monthly_rent" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('monthly_rent', $unit->monthly_rent ?? '')" required />
            <x-input-error class="mt-2" :messages="$fieldErrors('monthly_rent')" />
        </div>
    </div>

    <div>
        <x-input-label :for="$prefix.'-description'" :value="__('Description')" />
        <x-textarea-input :id="$prefix.'-description'" name="description" class="mt-1 block w-full" rows="4">{{ $field('description', $unit->description ?? '') }}</x-textarea-input>
        <x-input-error class="mt-2" :messages="$fieldErrors('description')" />
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
        <x-primary-button>{{ $submitLabel }}</x-primary-button>

        @if ($formKey)
            <button
                type="button"
                x-on:click="$dispatch('close-modal', @js($formKey))"
                class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200"
            >
                {{ __('Cancel') }}
            </button>
        @else
            <a href="{{ route('properties.show', $property) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </a>
        @endif
    </div>
</form>
