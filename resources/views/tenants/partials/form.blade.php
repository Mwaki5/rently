@php
    $formKey = $modal ?? null;
    $hasOldInput = $formKey === null || old('_modal') === $formKey;
    $field = fn (string $key, mixed $default = null): mixed => $hasOldInput ? old($key, $default) : $default;
    $fieldErrors = fn (string $key): array => $hasOldInput ? $errors->get($key) : [];
    $prefix = $prefix ?? 'tenant-form';
    $tenant = $tenant ?? null;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="space-y-6"
    x-data="{
        autoFilledRent: null,
        autoFilledDeposit: null,
        syncRent(event) {
            const option = event.target.selectedOptions[0];
            const rent = option?.dataset.rent;
            const deposit = option?.dataset.deposit;

            if (rent !== undefined) {
                this.$refs.monthlyRent.value = rent;
                this.autoFilledRent = rent;
            } else if (this.autoFilledRent !== null && this.$refs.monthlyRent.value === this.autoFilledRent) {
                this.$refs.monthlyRent.value = '';
                this.autoFilledRent = null;
            } else {
                this.autoFilledRent = null;
            }

            if (deposit !== undefined && deposit !== '') {
                this.$refs.depositAmount.value = deposit;
                this.autoFilledDeposit = deposit;
            } else if (this.autoFilledDeposit !== null && this.$refs.depositAmount.value === this.autoFilledDeposit) {
                this.$refs.depositAmount.value = '';
                this.autoFilledDeposit = null;
            }
        },
    }"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($formKey)
        <input type="hidden" name="_modal" value="{{ $formKey }}">
    @endif

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label :for="$prefix.'-name'" :value="__('Full name')" required />
            <x-text-input :id="$prefix.'-name'" name="name" type="text" class="mt-1 block w-full" :value="$field('name', $tenant?->name ?? '')" required autocomplete="name" />
            <x-input-error class="mt-2" :messages="$fieldErrors('name')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-phone'" :value="__('Phone number')" required />
            <x-text-input :id="$prefix.'-phone'" name="phone" type="tel" class="mt-1 block w-full" :value="$field('phone', $tenant?->phone ?? '')" required autocomplete="tel" placeholder="{{ __('e.g. +254 712 345 678') }}" />
            <x-input-error class="mt-2" :messages="$fieldErrors('phone')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-email'" :value="__('Email address')" />
            <x-text-input :id="$prefix.'-email'" name="email" type="email" class="mt-1 block w-full" :value="$field('email', $tenant?->email ?? '')" autocomplete="email" />
            <x-input-error class="mt-2" :messages="$fieldErrors('email')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-id-number'" :value="__('ID number')" />
            <x-text-input :id="$prefix.'-id-number'" name="id_number" type="text" class="mt-1 block w-full" :value="$field('id_number', $tenant?->id_number ?? '')" autocomplete="off" placeholder="{{ __('National ID or passport') }}" />
            <x-input-error class="mt-2" :messages="$fieldErrors('id_number')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-next-of-kin-name'" :value="__('Next of kin name')" />
            <x-text-input :id="$prefix.'-next-of-kin-name'" name="next_of_kin_name" type="text" class="mt-1 block w-full" :value="$field('next_of_kin_name', $tenant?->next_of_kin_name ?? '')" autocomplete="off" />
            <x-input-error class="mt-2" :messages="$fieldErrors('next_of_kin_name')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-next-of-kin-phone'" :value="__('Next of kin phone')" />
            <x-text-input :id="$prefix.'-next-of-kin-phone'" name="next_of_kin_phone" type="tel" class="mt-1 block w-full" :value="$field('next_of_kin_phone', $tenant?->next_of_kin_phone ?? '')" autocomplete="off" placeholder="{{ __('e.g. +254 712 345 678') }}" />
            <x-input-error class="mt-2" :messages="$fieldErrors('next_of_kin_phone')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-move-in-date'" :value="__('Move-in date')" required />
            <x-text-input :id="$prefix.'-move-in-date'" name="move_in_date" type="date" class="mt-1 block w-full" :value="$field('move_in_date', $tenant?->move_in_date?->format('Y-m-d') ?? now()->format('Y-m-d'))" required />
            <x-input-error class="mt-2" :messages="$fieldErrors('move_in_date')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-unit-id'" :value="__('Unit')" />
            <x-select-input :id="$prefix.'-unit-id'" name="unit_id" class="mt-1 block w-full" x-on:change="syncRent($event)">
                <option value="">{{ __('No unit assigned') }}</option>

                @foreach ($units->groupBy(fn ($unit): string => $unit->property->name) as $propertyName => $propertyUnits)
                    <optgroup label="{{ $propertyName }}">
                        @foreach ($propertyUnits as $unit)
                            <option value="{{ $unit->id }}" data-rent="{{ $unit->monthly_rent }}" data-deposit="{{ $unit->unitType?->deposit_amount }}" @selected((string) $field('unit_id', $tenant?->unit_id ?? '') === (string) $unit->id)>
                                {{ $unit->name }} — {{ $unit->unitType?->name ?? __('No type') }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </x-select-input>
            <x-input-error class="mt-2" :messages="$fieldErrors('unit_id')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-monthly-rent'" :value="__('Monthly rent (:currency)', ['currency' => $account->currency])" />
            <x-text-input :id="$prefix.'-monthly-rent'" name="monthly_rent" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('monthly_rent', $tenant?->monthly_rent ?? '')" placeholder="{{ __('Defaults to the unit rent') }}" x-ref="monthlyRent" />
            <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ __('Fills in from the selected unit. You can adjust it.') }}</p>
            <x-input-error class="mt-2" :messages="$fieldErrors('monthly_rent')" />
        </div>

        <div>
            <x-input-label :for="$prefix.'-lease-ends-on'" :value="__('Lease ends on')" />
            <x-text-input :id="$prefix.'-lease-ends-on'" name="lease_ends_on" type="date" class="mt-1 block w-full" :value="$field('lease_ends_on', $tenant?->activeLease?->ends_on?->format('Y-m-d') ?? '')" />
            <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ __('Optional planned end date for the lease.') }}</p>
            <x-input-error class="mt-2" :messages="$fieldErrors('lease_ends_on')" />
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-5 dark:border-gray-800 dark:bg-gray-900/40">
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-input-label :for="$prefix.'-deposit-amount'" :value="__('Security deposit (:currency)', ['currency' => $account->currency])" />
                <x-text-input :id="$prefix.'-deposit-amount'" name="deposit_amount" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="$field('deposit_amount', $tenant?->activeLease?->deposit_amount ?? '')" placeholder="{{ __('Optional') }}" x-ref="depositAmount" />
                <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ __('Defaults to the selected unit type deposit. You can adjust it. Refundable at move-out after deductions.') }}</p>
                <x-input-error class="mt-2" :messages="$fieldErrors('deposit_amount')" />
            </div>

            <div class="flex items-end">
                <p class="text-xs text-slate-500 dark:text-gray-400">
                    {{ __('Only applies when a unit is assigned. Leave the amount empty when no deposit is required.') }}
                </p>
            </div>
        </div>
    </div>

    <div>
        <x-input-label :for="$prefix.'-notes'" :value="__('Notes')" />
        <x-textarea-input :id="$prefix.'-notes'" name="notes" class="mt-1 block w-full" rows="3">{{ $field('notes', $tenant?->notes ?? '') }}</x-textarea-input>
        <x-input-error class="mt-2" :messages="$fieldErrors('notes')" />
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
            <a href="{{ route('tenants.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                {{ __('Cancel') }}
            </a>
        @endif
    </div>
</form>
