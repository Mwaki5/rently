@php
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'property-form';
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
        <x-input-label :for="$prefix.'-name'" :value="__('Property name')" required />
        <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $property->name ?? '')" required />
        <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
    </div>

    <div>
        <x-input-label :for="$prefix.'-address-line-2'" :value="__('Address line 2')" />
        <x-text-input :id="$prefix.'-address-line-2'" name="address_line_2" type="text" class="mt-1 block w-full" :value="$field('address_line_2', $property->address_line_2 ?? '')" autocomplete="address-line2" />
        <x-input-error class="mt-2" :messages="$fieldErrors('address_line_2')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-city'" :value="__('City')" />
            <x-text-input :id="$prefix.'-city'" name="city" type="text" class="mt-1 block w-full" :value="$field('city', $property->city ?? '')" autocomplete="address-level2" />
            <x-input-error class="mt-2" :messages="$fieldErrors('city')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-region'" :value="__('Region / county')" />
            <x-text-input :id="$prefix.'-region'" name="region" type="text" class="mt-1 block w-full" :value="$field('region', $property->region ?? '')" autocomplete="address-level1" />
            <x-input-error class="mt-2" :messages="$fieldErrors('region')" />
        </div>
    </div>

    <div>
        <x-input-label :for="$prefix.'-description'" :value="__('Description')" />
        <x-textarea-input :id="$prefix.'-description'" name="description" class="mt-1 block w-full" rows="4">{{ $field('description', $property->description ?? '') }}</x-textarea-input>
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
            <a href="{{ isset($property) ? route('properties.show', $property) : route('properties.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </a>
        @endif
    </div>
</form>
