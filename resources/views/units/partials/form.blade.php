@php
    $statuses = \App\Enums\UnitStatus::cases();
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'unit-form';
    $selectedType = (string) $field('unit_type_id', $unit?->unit_type_id ?? '');
    $typeData = $unitTypes->mapWithKeys(fn ($type): array => [
        $type->id => [
            'rent' => (float) $type->monthly_rent,
            'deposit' => (float) $type->deposit_amount,
        ],
    ]);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($formKey)
        <input type="hidden" name="_modal" value="{{ $formKey }}">
    @endif

    @if ($unitTypes->isEmpty())
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
            {{ __('No unit types yet.') }}
            <a href="{{ route('unit-types.index') }}" class="font-semibold underline hover:no-underline">{{ __('Create a unit type first') }}</a>
        </div>
    @endif

    <div>
        <x-input-label :for="$prefix.'-name'" :value="__('Unit name')" required />
        <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $unit->name ?? '')" required placeholder="{{ __('e.g. A1, Ground floor left') }}" />
        <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
    </div>

    <div
        class="grid gap-6 sm:grid-cols-2"
        x-data="{
            types: {{ \Illuminate\Support\Js::from($typeData) }},
            selected: {{ \Illuminate\Support\Js::from($selectedType) }},
            currency: {{ \Illuminate\Support\Js::from($account->currency) }},
            get current() {
                return this.types[this.selected] ?? null;
            },
            money(value) {
                return new Intl.NumberFormat('en-KE', {
                    style: 'currency',
                    currency: this.currency,
                    maximumFractionDigits: 0,
                }).format(Number(value || 0));
            },
        }"
    >
        <div>
            <x-input-label :for="$prefix.'-unit-type-id'" :value="__('Unit type')" required />
            <x-select-input :id="$prefix.'-unit-type-id'" name="unit_type_id" class="mt-1 block w-full" x-model="selected" required>
                <option value="">{{ __('Select a unit type') }}</option>
                @foreach ($unitTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('unit_type_id')" />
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

        <div class="sm:col-span-2">
            <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-5 sm:grid-cols-2 dark:border-gray-800 dark:bg-gray-900/40">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Monthly rent') }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900 tabular-nums dark:text-gray-100" x-text="current ? money(current.rent) : '—'"></p>
                </div>

                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Security deposit') }}</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900 tabular-nums dark:text-gray-100" x-text="current ? money(current.deposit) : '—'"></p>
                </div>
            </div>

            <p class="mt-2 text-xs text-slate-500 dark:text-gray-400">
                {{ __('Rent and deposit come from the selected unit type.') }}
                <a href="{{ route('unit-types.index') }}" class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">{{ __('Manage unit types') }}</a>
            </p>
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
