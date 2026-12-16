@php
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'unit-type-form';
    $unitType = $unitType ?? null;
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
        <x-input-label :for="$prefix.'-name'" :value="__('Type name')" required />
        <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $unitType->name ?? '')" required placeholder="{{ __('e.g. Bedsitter, Shop, 2 Bedroom') }}" />
        <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-monthly-rent'" :value="__('Monthly rent (:currency)', ['currency' => $account->currency])" required />
            <x-text-input :id="$prefix.'-monthly-rent'" name="monthly_rent" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('monthly_rent', $unitType->monthly_rent ?? '')" required />
            <x-input-error class="mt-2" :messages="$fieldErrors('monthly_rent')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-deposit-amount'" :value="__('Security deposit (:currency)', ['currency' => $account->currency])" />
            <x-text-input :id="$prefix.'-deposit-amount'" name="deposit_amount" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('deposit_amount', $unitType->deposit_amount ?? '')" placeholder="{{ __('Optional') }}" />
            <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ __('Suggested deposit when a tenant takes a unit of this type. You can still change it on the lease.') }}</p>
            <x-input-error class="mt-2" :messages="$fieldErrors('deposit_amount')" />
        </div>
    </div>

    <div>
        <x-input-label :for="$prefix.'-description'" :value="__('Description')" />
        <x-textarea-input :id="$prefix.'-description'" name="description" class="mt-1 block w-full" rows="3">{{ $field('description', $unitType->description ?? '') }}</x-textarea-input>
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
        @endif
    </div>
</form>
