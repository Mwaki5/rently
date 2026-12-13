@php
    $statuses = \App\Enums\UnitStatus::cases();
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
            <x-input-label :for="$prefix.'-floor'" :value="__('Floor')" />
            <x-text-input :id="$prefix.'-floor'" name="floor" type="text" class="mt-1 block w-full" :value="$field('floor', $unit->floor ?? '')" placeholder="{{ __('e.g. Ground, 2nd') }}" />
            <x-input-error class="mt-2" :messages="$fieldErrors('floor')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-status'" :value="__('Status')" required />
            <x-select-input :id="$prefix.'-status'" name="status" class="mt-1 block w-full" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($field('status', $unit->status->value ?? \App\Enums\UnitStatus::Vacant->value) === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('status')" />
        </div>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-bedrooms'" :value="__('Bedrooms')" />
            <x-text-input :id="$prefix.'-bedrooms'" name="bedrooms" type="number" min="0" max="50" step="1" class="mt-1 block w-full" :value="$field('bedrooms', $unit->bedrooms ?? '')" />
            <x-input-error class="mt-2" :messages="$fieldErrors('bedrooms')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-bathrooms'" :value="__('Bathrooms')" />
            <x-text-input :id="$prefix.'-bathrooms'" name="bathrooms" type="number" min="0" max="50" step="0.5" class="mt-1 block w-full" :value="$field('bathrooms', $unit->bathrooms ?? '')" />
            <x-input-error class="mt-2" :messages="$fieldErrors('bathrooms')" />
        </div>
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-size-sqm'" :value="__('Size (m²)')" />
            <x-text-input :id="$prefix.'-size-sqm'" name="size_sqm" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('size_sqm', $unit->size_sqm ?? '')" />
            <x-input-error class="mt-2" :messages="$fieldErrors('size_sqm')" />
        </div>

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
