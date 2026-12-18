<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Properties')"
                :subtitle="__('Buildings in the :account account.', ['account' => $account->name])"
            >
                <a
                    href="{{ route('properties.report', array_filter(['q' => $search], fn ($value): bool => $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'property-create')"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add property') }}
                    </button>
                @endunless
            </x-page-header>

            <x-list-search
                :action="route('properties.index')"
                :value="$search"
                input-id="property-search"
                :placeholder="__('Property, city or address')"
            />

            @if ($properties->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? __('No properties match your search') : __('No properties yet')"
                    :description="$search !== '' ? __('Try another property name or location.') : __('Add your first rental building to begin creating units.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </x-slot>

                    @if ($search === '')
                        @unless (session()->has('impersonator_id'))
                            <button
                                type="button"
                                x-on:click="$dispatch('open-modal', 'property-create')"
                                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                            >
                                {{ __('Add property') }}
                            </button>
                        @endunless
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Property') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Location') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Units') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($properties as $property)
                                    @php
                                        $location = collect([$property->city, $property->region])
                                            ->filter()
                                            ->implode(', ');
                                    @endphp

                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <a href="{{ route('properties.show', $property) }}" class="block max-w-[14rem] truncate text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $property->name }}
                                            </a>

                                            @if ($property->address_line)
                                                <div class="mt-0.5 max-w-[14rem] truncate text-xs text-slate-500 dark:text-gray-400">{{ $property->address_line }}</div>
                                            @endif
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            <div class="max-w-[14rem] truncate text-sm text-slate-600 dark:text-gray-300">
                                                {{ $location !== '' ? $location : '—' }}
                                            </div>
                                        </td>

                                        <td class="px-3 py-4 sm:px-6">
                                            <div class="flex items-center gap-2 whitespace-nowrap">
                                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                    {{ trans_choice(':count unit|:count units', $property->units_count) }}
                                                </span>

                                                @if ($property->vacant_units_count > 0)
                                                    <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                                        {{ __(':count vacant', ['count' => $property->vacant_units_count]) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-1">
                                                <a
                                                    href="{{ route('properties.show', $property) }}"
                                                    title="{{ __('View') }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-indigo-400"
                                                >
                                                    <span class="sr-only">{{ __('View :property', ['property' => $property->name]) }}</span>
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                </a>

                                                @unless (session()->has('impersonator_id'))
                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'property-edit-{{ $property->id }}')"
                                                        title="{{ __('Edit') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                                                    >
                                                        <span class="sr-only">{{ __('Edit :property', ['property' => $property->name]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.625a2.25 2.25 0 01-2.25 2.25H5.25a2.25 2.25 0 01-2.25-2.25V6.75A2.25 2.25 0 015.25 4.5h5.625" />
                                                        </svg>
                                                    </button>

                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'property-delete-{{ $property->id }}')"
                                                        title="{{ __('Delete') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:text-gray-400 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                    >
                                                        <span class="sr-only">{{ __('Delete :property', ['property' => $property->name]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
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
                    {{ $properties->links() }}
                </div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        <x-form-modal
            name="property-create"
            :title="__('Add property')"
            :subtitle="__('Create a rental building for :account.', ['account' => $account->name])"
            :show="old('_modal') === 'property-create'"
        >
            @include('properties.partials.form', [
                'action' => route('properties.store'),
                'method' => 'POST',
                'submitLabel' => __('Create property'),
                'property' => null,
                'modal' => 'property-create',
                'prefix' => 'property-create',
            ])
        </x-form-modal>

        @foreach ($properties as $property)
            <x-form-modal
                :name="'property-edit-'.$property->id"
                :title="__('Edit property')"
                :subtitle="$property->name"
                :show="old('_modal') === 'property-edit-'.$property->id"
            >
                @include('properties.partials.form', [
                    'action' => route('properties.update', $property),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'modal' => 'property-edit-'.$property->id,
                    'prefix' => 'property-edit-'.$property->id,
                ])
            </x-form-modal>

            <x-confirm-dialog
                :name="'property-delete-'.$property->id"
                :title="__('Delete :property?', ['property' => $property->name])"
                :description="__('This removes the property and all of its units. This cannot be undone from the interface.')"
                :action="route('properties.destroy', $property)"
                :confirm-label="__('Delete property')"
            />
        @endforeach
    @endunless
</x-app-layout>
