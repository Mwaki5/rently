<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Units')"
                :subtitle="__('Every leasable room across your properties.')"
            >
                <a
                    href="{{ route('units.report', array_filter(['q' => $search], fn ($value): bool => $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <button type="button" x-on:click="$dispatch('open-modal', 'unit-create')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add unit') }}
                    </button>
                @endunless

                <a href="{{ route('properties.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                    {{ __('View properties') }}
                </a>

                <a href="{{ route('unit-types.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Unit types') }}
                </a>
            </x-page-header>

            <x-list-search
                :action="route('units.index')"
                :value="$search"
                input-id="unit-search"
                :placeholder="__('Unit, property, type or tenant')"
            />

            @if ($units->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? __('No units match your search') : __('No units yet')"
                    :description="$search !== '' ? __('Try a different unit, property, type or tenant name.') : __('Add a room or space and choose which property it belongs to.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                        </svg>
                    </x-slot>

                    @unless (session()->has('impersonator_id'))
                        <button type="button" x-on:click="$dispatch('open-modal', 'unit-create')" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            {{ __('Add unit') }}
                        </button>
                    @endunless
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Unit') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Property') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Rent') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Type') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-6 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($units as $unit)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $unit->name }}</div>
                                            <div class="text-xs text-slate-500 dark:text-gray-400">
                                                {{ $unit->unitType?->name ?? __('No type') }}
                                                @if ($unit->activeTenant)
                                                    <span class="text-slate-400 dark:text-gray-500">·</span> {{ $unit->activeTenant->name }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-gray-300">
                                            <a href="{{ route('properties.show', $unit->property) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                                {{ $unit->property->name }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                            <x-money :amount="$unit->monthly_rent" :currency="$account->currency" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-gray-300">
                                            {{ $unit->unitType?->name ?? __('No type') }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <x-status-badge :status="$unit->status" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex items-center justify-end gap-3">
                                                @unless (session()->has('impersonator_id'))
                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'unit-edit-{{ $unit->id }}')"
                                                        class="font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                                    >
                                                        {{ __('Edit') }}
                                                    </button>

                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'unit-delete-{{ $unit->id }}')"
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

                <div>
                    {{ $units->links() }}
                </div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        <x-form-modal
            name="unit-create"
            :title="__('Add unit')"
            :subtitle="__('Choose a property, then add a leasable room or space.')"
            :show="old('_modal') === 'unit-create'"
        >
            @include('units.partials.form', [
                'action' => route('units.store'),
                'method' => 'POST',
                'submitLabel' => __('Add unit'),
                'unit' => null,
                'modal' => 'unit-create',
                'prefix' => 'unit-create',
                'properties' => $properties,
                'showPropertySelector' => true,
                'unitTypes' => $unitTypes,
            ])
        </x-form-modal>

        @foreach ($units as $unit)
            <x-form-modal
                :name="'unit-edit-'.$unit->id"
                :title="__('Edit unit')"
                :subtitle="__(':unit in :property', ['unit' => $unit->name, 'property' => $unit->property->name])"
                :show="old('_modal') === 'unit-edit-'.$unit->id"
            >
                @include('units.partials.form', [
                    'action' => route('properties.units.update', [$unit->property, $unit]),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'modal' => 'unit-edit-'.$unit->id,
                    'prefix' => 'unit-edit-'.$unit->id,
                    'unitTypes' => $unitTypes,
                ])
            </x-form-modal>

            <x-confirm-dialog
                :name="'unit-delete-'.$unit->id"
                :title="__('Delete :unit?', ['unit' => $unit->name])"
                :description="__('The unit will be removed from :property.', ['property' => $unit->property->name])"
                :action="route('properties.units.destroy', [$unit->property, $unit])"
                :confirm-label="__('Delete unit')"
            />
        @endforeach
    @endunless
</x-app-layout>
