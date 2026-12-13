<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-page-header
                :title="$property->name"
                :subtitle="collect([$property->address_line_1, $property->address_line_2, $property->city, $property->region, $property->country])->filter()->implode(', ')"
            >
                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'unit-create')"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    {{ __('Add unit') }}
                </button>

                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'property-edit')"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    {{ __('Edit') }}
                </button>

                <button
                    type="button"
                    x-on:click="$dispatch('open-modal', 'property-delete')"
                    class="inline-flex items-center rounded-lg border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 shadow-sm transition hover:bg-rose-50 dark:border-rose-900 dark:bg-gray-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                >
                    {{ __('Delete') }}
                </button>
            </x-page-header>

            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-card :label="__('Total units')" :value="$unitStats['total']" tone="indigo" />
                <x-stat-card :label="__('Vacant')" :value="$unitStats['vacant']" tone="green" />
                <x-stat-card :label="__('Occupied')" :value="$unitStats['occupied']" tone="sky" />
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-6 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Units') }}</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Rooms or spaces available for leasing in this property.') }}</p>
                    </div>

                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'unit-create')"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                    >
                        {{ __('Add unit') }}
                    </button>
                </div>

                @if ($property->units->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            :title="__('No units yet')"
                            :description="__('Add the rooms or spaces that tenants can lease.')"
                        >
                            <x-slot name="icon">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                                </svg>
                            </x-slot>

                            <button
                                type="button"
                                x-on:click="$dispatch('open-modal', 'unit-create')"
                                class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                            >
                                {{ __('Add unit') }}
                            </button>
                        </x-empty-state>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Unit') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Rent') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Layout') }}</th>
                                    <th scope="col" class="px-6 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-6 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($property->units as $unit)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $unit->name }}</div>
                                            @if ($unit->floor)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ __('Floor: :floor', ['floor' => $unit->floor]) }}</div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                            <x-money :amount="$unit->monthly_rent" :currency="$account->currency" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600 dark:text-gray-300">
                                            {{ trans_choice(':count bedroom|:count bedrooms', (int) $unit->bedrooms) }}
                                            &middot;
                                            {{ __(':count baths', ['count' => rtrim(rtrim((string) $unit->bathrooms, '0'), '.')]) }}
                                            @if ($unit->size_sqm)
                                                &middot;
                                                {{ __(':size m²', ['size' => rtrim(rtrim((string) $unit->size_sqm, '0'), '.')]) }}
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <x-status-badge :status="$unit->status" />
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="flex items-center justify-end gap-3">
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
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($property->description)
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('About this property') }}</h3>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-600 dark:text-gray-300">{{ $property->description }}</p>
                </section>
            @endif
        </div>
    </div>

    <x-form-modal
        name="unit-create"
        :title="__('Add unit')"
        :subtitle="__('Add a leasable room or space to :property.', ['property' => $property->name])"
        :show="old('_modal') === 'unit-create'"
    >
        @include('units.partials.form', [
            'action' => route('properties.units.store', $property),
            'method' => 'POST',
            'submitLabel' => __('Add unit'),
            'unit' => null,
            'modal' => 'unit-create',
            'prefix' => 'unit-create',
        ])
    </x-form-modal>

    <x-form-modal
        name="property-edit"
        :title="__('Edit property')"
        :subtitle="$property->name"
        :show="old('_modal') === 'property-edit'"
    >
        @include('properties.partials.form', [
            'action' => route('properties.update', $property),
            'method' => 'PATCH',
            'submitLabel' => __('Save changes'),
            'modal' => 'property-edit',
            'prefix' => 'property-edit',
        ])
    </x-form-modal>

    <x-confirm-dialog
        name="property-delete"
        :title="__('Delete :property?', ['property' => $property->name])"
        :description="__('This removes the property and all of its units. This cannot be undone from the interface.')"
        :action="route('properties.destroy', $property)"
        confirm-label="{{ __('Delete property') }}"
    />

    @foreach ($property->units as $unit)
        <x-form-modal
            :name="'unit-edit-'.$unit->id"
            :title="__('Edit unit')"
            :subtitle="__(':unit in :property', ['unit' => $unit->name, 'property' => $property->name])"
            :show="old('_modal') === 'unit-edit-'.$unit->id"
        >
            @include('units.partials.form', [
                'action' => route('properties.units.update', [$property, $unit]),
                'method' => 'PATCH',
                'submitLabel' => __('Save changes'),
                'modal' => 'unit-edit-'.$unit->id,
                'prefix' => 'unit-edit-'.$unit->id,
            ])
        </x-form-modal>

        <x-confirm-dialog
            :name="'unit-delete-'.$unit->id"
            :title="__('Delete :unit?', ['unit' => $unit->name])"
            :description="__('The unit will be removed from this property.')"
            :action="route('properties.units.destroy', [$property, $unit])"
            confirm-label="{{ __('Delete unit') }}"
        />
    @endforeach
</x-app-layout>
