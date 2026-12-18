<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Unit types')"
                :subtitle="__('Reusable room layouts with their rent and suggested deposit.')"
            >
                <a
                    href="{{ route('unit-types.report') }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                <a href="{{ route('units.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('View units') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'unit-type-create')"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add unit type') }}
                    </button>
                @endunless
            </x-page-header>

            @if ($types->isEmpty())
                <x-empty-state
                    :title="__('No unit types yet')"
                    :description="__('Create a type such as Bedsitter, Shop or 1 Bedroom, then set its rent and deposit once. Every unit you add of that type inherits them.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.169.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                        </svg>
                    </x-slot>

                    @unless (session()->has('impersonator_id'))
                        <button
                            type="button"
                            x-on:click="$dispatch('open-modal', 'unit-type-create')"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                        >
                            {{ __('Add unit type') }}
                        </button>
                    @endunless
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Type') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Monthly rent') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Deposit') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Units') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($types as $unitType)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-4 py-4 sm:px-6">
                                            <div class="max-w-[16rem] truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $unitType->name }}</div>

                                            @if ($unitType->description)
                                                <div class="mt-0.5 max-w-[16rem] truncate text-xs text-slate-500 dark:text-gray-400">{{ $unitType->description }}</div>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$unitType->monthly_rent" :currency="$account->currency" :precision="0" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 md:table-cell dark:text-gray-300">
                                            @if ((float) $unitType->deposit_amount > 0)
                                                <x-money :amount="$unitType->deposit_amount" :currency="$account->currency" :precision="0" />
                                            @else
                                                {{ __('None') }}
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">
                                            {{ trans_choice(':count unit|:count units', $unitType->units_count) }}
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-4 text-right text-sm sm:px-6">
                                            <div class="flex items-center justify-end gap-3">
                                                @unless (session()->has('impersonator_id'))
                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'unit-type-edit-{{ $unitType->id }}')"
                                                        class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                                    >
                                                        {{ __('Edit') }}
                                                    </button>

                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'unit-type-delete-{{ $unitType->id }}')"
                                                        class="font-medium text-rose-600 hover:text-rose-500 dark:text-rose-400"
                                                    >
                                                        {{ __('Delete') }}
                                                    </button>
                                                @endunless
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($types->hasPages())
                <div>{{ $types->links() }}</div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        <x-form-modal
            name="unit-type-create"
            :title="__('Add unit type')"
            :subtitle="__('Set the rent and deposit once, then reuse the type on every unit.')"
            :show="old('_modal') === 'unit-type-create'"
        >
            @include('unit-types.partials.form', [
                'action' => route('unit-types.store'),
                'method' => 'POST',
                'submitLabel' => __('Create unit type'),
                'unitType' => null,
                'modal' => 'unit-type-create',
                'prefix' => 'unit-type-create',
            ])
        </x-form-modal>

        @foreach ($types as $unitType)
            <x-form-modal
                :name="'unit-type-edit-'.$unitType->id"
                :title="__('Edit unit type')"
                :subtitle="$unitType->name"
                :show="old('_modal') === 'unit-type-edit-'.$unitType->id"
            >
                @include('unit-types.partials.form', [
                    'action' => route('unit-types.update', $unitType),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'unitType' => $unitType,
                    'modal' => 'unit-type-edit-'.$unitType->id,
                    'prefix' => 'unit-type-edit-'.$unitType->id,
                ])
            </x-form-modal>

            <x-confirm-dialog
                :name="'unit-type-delete-'.$unitType->id"
                :title="__('Delete :type?', ['type' => $unitType->name])"
                :description="__('Only types that no unit uses can be deleted. Change those units to another type first.')"
                :action="route('unit-types.destroy', $unitType)"
                :confirm-label="__('Delete unit type')"
            />
        @endforeach
    @endunless
</x-app-layout>
