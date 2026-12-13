<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Dashboard')"
                :subtitle="__('A snapshot of your portfolio, rent roll and vacancy performance.')"
            >
                <a href="{{ route('properties.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                    {{ __('View properties') }}
                </a>

                <button type="button" x-on:click="$dispatch('open-modal', 'property-create')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    {{ __('Add property') }}
                </button>
            </x-page-header>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <x-stat-card
                    :label="__('Properties')"
                    :value="$stats['properties']"
                    :hint="trans_choice(':count total unit across the portfolio|:count total units across the portfolio', $stats['units'])"
                    tone="indigo"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Occupancy rate')"
                    :value="$stats['occupancy_rate'].'%'"
                    :hint="__(':occupied of :total units occupied', ['occupied' => $stats['occupied'], 'total' => $stats['units']])"
                    :progress="$stats['occupancy_rate']"
                    tone="sky"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18zm0 0a9 9 0 01-4.5-16.794M12 21a9 9 0 004.5-16.794M12 7.5V12l3 1.5" />
                        </svg>
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Expected monthly rent')"
                    :hint="trans_choice('Based on :count occupied unit|Based on :count occupied units', $stats['occupied'])"
                    tone="violet"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9m18 0V6a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 6v3" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['expected_monthly_rent']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Collected this month')"
                    :hint="__('0% of :month expected rent', ['month' => $stats['month']])"
                    :progress="0"
                    tone="green"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 3h6m-9 6h12a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0018 4.5H6a2.25 2.25 0 00-2.25 2.25v12.75A2.25 2.25 0 006 21.75zM9 8.25h6" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['collected']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Expenses this month')"
                    :hint="__('Running costs recorded for :month', ['month' => $stats['month']])"
                    tone="red"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25M9 16.5v.75m3-3v3M15 12v6m-7.5 3h9a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08M4.5 3.75v16.5h1.5" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['expenses']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Net income')"
                    :hint="$stats['expenses'] > $stats['collected'] ? __('Expenses exceed collected rent') : ($stats['collected'] > $stats['expenses'] ? __('Collected rent exceeds expenses') : __('No income or expenses recorded yet'))"
                    tone="rose"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 005.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['net_income']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <!-- Recent properties -->
                <section class="flex flex-col rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent properties') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Latest buildings in your portfolio.') }}</p>
                        </div>

                        <a href="{{ route('properties.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('View all') }}
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex-1 p-6">
                        @if ($recentProperties->isEmpty())
                            <x-empty-state
                                :title="__('No properties yet')"
                                :description="__('Add your first property to see it here.')"
                                class="border-0 bg-transparent py-8 dark:bg-transparent"
                            >
                                <x-slot name="icon">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                    </svg>
                                </x-slot>

                                <button type="button" x-on:click="$dispatch('open-modal', 'property-create')" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                                    {{ __('Add property') }}
                                </button>
                            </x-empty-state>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($recentProperties as $property)
                                    <li>
                                        <a href="{{ route('properties.show', $property) }}" class="flex items-center justify-between gap-4 py-3 transition first:pt-0 last:pb-0 hover:text-indigo-600 dark:hover:text-indigo-400">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $property->name }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-gray-400">
                                                    {{ collect([$property->address_line_1, $property->city])->filter()->implode(', ') }}
                                                </p>
                                            </div>

                                            <div class="shrink-0 text-right">
                                                <p class="text-xs font-medium text-slate-600 dark:text-gray-300">
                                                    {{ trans_choice(':count unit|:count units', $property->units_count) }}
                                                </p>
                                                <p class="text-xs text-emerald-600 dark:text-emerald-400">
                                                    {{ __(':count vacant', ['count' => $property->vacant_units_count]) }}
                                                </p>
                                            </div>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                <!-- Vacant units -->
                <section class="flex flex-col rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Vacant units') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Units ready to be leased.') }}</p>
                        </div>

                        <a href="{{ route('units.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('View all') }}
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex-1 p-6">
                        @if ($vacantUnits->isEmpty())
                            <x-empty-state
                                :title="__('No vacant units')"
                                :description="__('Units marked vacant will appear here.')"
                                class="border-0 bg-transparent py-8 dark:bg-transparent"
                            >
                                <x-slot name="icon">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                                    </svg>
                                </x-slot>

                                <a href="{{ route('properties.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                                    {{ __('Manage properties') }}
                                </a>
                            </x-empty-state>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($vacantUnits as $unit)
                                    <li>
                                        <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                            <div class="min-w-0">
                                                <a href="{{ route('properties.show', $unit->property) }}" class="truncate text-sm font-medium text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                    {{ $unit->name }}
                                                </a>
                                                <p class="truncate text-xs text-slate-500 dark:text-gray-400">{{ $unit->property->name }}</p>
                                            </div>

                                            <div class="shrink-0 text-right">
                                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                    <x-money :amount="$unit->monthly_rent" :currency="$account->currency" :precision="0" />
                                                </p>
                                                <x-status-badge :status="$unit->status" class="mt-1" />
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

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
            'prefix' => 'dashboard-property-create',
        ])
    </x-form-modal>
</x-app-layout>
