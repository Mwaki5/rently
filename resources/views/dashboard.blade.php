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

                @unless (session()->has('impersonator_id'))
                    <button type="button" x-on:click="$dispatch('open-modal', 'property-create')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add property') }}
                    </button>
                @endunless
            </x-page-header>

            <section class="flex flex-col gap-4 rounded-xl border border-indigo-100 bg-white px-4 py-3 shadow-sm shadow-slate-200/30 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-950 dark:bg-gray-900 dark:shadow-none" aria-label="{{ __('Getting started') }}">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950 dark:text-indigo-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6.75 6.75 0 100-13.5 6.75 6.75 0 000 13.5zM12 11.25v4.5m0-7.5h.008v.008H12V8.25z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ __('New to Rently?') }}</p>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-gray-400">{{ __('Click to view the step-by-step setup guide, with examples.') }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 sm:shrink-0">
                    <p class="text-xs font-medium text-slate-500 dark:text-gray-400">
                        {{ __(':complete of :total steps complete', ['complete' => $setupCompleteCount, 'total' => count($setupSteps)]) }}
                    </p>
                    <button type="button" x-on:click="$dispatch('open-modal', 'setup-guide')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950">
                        {{ __('View setup guide') }}
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </button>
                </div>
            </section>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <x-stat-card
                    :label="__('Properties')"
                    :value="$stats['properties']"
                    :hint="trans_choice(':count total unit across the portfolio|:count total units across the portfolio', $stats['units']).' · '.trans_choice(':count active tenant|:count active tenants', $stats['active_tenants'])"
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
                    :hint="__(':percent% of :month expected rent', ['percent' => $stats['collected_progress'], 'month' => $stats['month']])"
                    :progress="$stats['collected_progress']"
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
                    :label="__('Outstanding invoices')"
                    :hint="__('Unpaid or part paid across all leases')"
                    tone="amber"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['outstanding']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Deposits held')"
                    :hint="__('Refundable balances across leases')"
                    tone="violet"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </x-slot>

                    <x-slot name="value">
                        <x-money :amount="$stats['deposits_held']" :currency="$account->currency" :precision="0" />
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

                                @unless (session()->has('impersonator_id'))
                                    <button type="button" x-on:click="$dispatch('open-modal', 'property-create')" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                                        {{ __('Add property') }}
                                    </button>
                                @endunless
                            </x-empty-state>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($recentProperties as $property)
                                    <li>
                                        <a href="{{ route('properties.show', $property) }}" class="flex items-center justify-between gap-4 py-3 transition first:pt-0 last:pb-0 hover:text-indigo-600 dark:hover:text-indigo-400">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $property->name }}</p>
                                                <p class="truncate text-xs text-slate-500 dark:text-gray-400">
                                                    {{ collect([$property->address_line, $property->city])->filter()->implode(', ') }}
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

    <x-modal name="setup-guide" max-width="2xl">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ __('Set up your rental portfolio') }}</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Follow these steps in order. The examples use a small Nairobi apartment building; adjust names and amounts to match your rentals.') }}</p>
                <p class="mt-2 text-xs font-medium text-indigo-700 dark:text-indigo-300">
                    {{ __(':complete of :total steps complete', ['complete' => $setupCompleteCount, 'total' => count($setupSteps)]) }}
                </p>
            </div>
            <button type="button" x-on:click="$dispatch('close-modal', 'setup-guide')" class="-me-2 -mt-1 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-gray-800 dark:hover:text-gray-200" aria-label="{{ __('Close') }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="max-h-[70vh] space-y-4 overflow-y-auto px-6 py-5">
            @foreach ($setupSteps as $index => $step)
                <article class="rounded-xl border border-slate-200 p-4 dark:border-gray-800">
                    <div class="flex items-start gap-3">
                        <span @class([
                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' => $step['complete'],
                            'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' => ! $step['complete'],
                        ])>
                            @if ($step['complete'])
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span class="sr-only">{{ __('Complete') }}</span>
                            @else
                                {{ $index + 1 }}
                            @endif
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $step['title'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600 dark:text-gray-300">{{ $step['description'] }}</p>
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:bg-gray-800 dark:text-gray-300">
                                <span class="font-semibold text-slate-800 dark:text-gray-100">{{ __('Example:') }}</span>
                                @switch($index)
                                    @case(0)
                                        {{ __('Create “Sunrise Apartments” in Westlands, Nairobi. Use one property for each building or rental location you manage.') }}
                                        @break
                                    @case(1)
                                        {{ __('Create “Bedsitter” with Ksh 8,000 monthly rent and an optional Ksh 8,000 deposit. Create another type for a 1 bedroom unit at Ksh 18,000 if needed.') }}
                                        @break
                                    @case(2)
                                        {{ __('Select Sunrise Apartments, choose the Bedsitter type, and name units A-01 and A-02. The unit type supplies the suggested rent and deposit.') }}
                                        @break
                                    @case(3)
                                        {{ __('Add Jane Wanjiku, choose vacant unit A-01, enter the move-in date, and review the rent and deposit. Assigning a vacant unit starts the lease and issues its initial invoices.') }}
                                        @break
                                    @case(4)
                                        {{ __('When Jane pays Ksh 8,000 by M-Pesa, record the tenant, amount, date, channel, and transaction reference. The ledger applies confirmed payments to the oldest open invoices first.') }}
                                        @break
                                @endswitch
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 pl-10">
                        @if ($step['complete'])
                            <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ __('Done') }}</span>
                        @elseif ($step['available'])
                            <a href="{{ $step['href'] }}" class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                {{ __('Go to :step', ['step' => $step['title']]) }}
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        @else
                            <span class="text-xs text-slate-400 dark:text-gray-500">{{ __('Complete earlier steps to unlock this step.') }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </x-modal>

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
                'prefix' => 'dashboard-property-create',
            ])
        </x-form-modal>
    @endunless
</x-app-layout>
