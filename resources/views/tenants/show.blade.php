<x-app-layout>
    @php($activeLease = $leases->first(fn ($lease): bool => $lease->isActive()))
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <nav class="flex items-center gap-1.5 text-sm text-slate-500 dark:text-gray-400" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('tenants.index') }}" class="hover:text-slate-900 dark:hover:text-gray-200">{{ __('Tenants') }}</a>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="truncate text-slate-700 dark:text-gray-300">{{ $tenant->name }}</span>
            </nav>

            <x-page-header
                :title="$tenant->name"
                :subtitle="__('Tenant profile, unit and occupancy history.')"
            >
                <a href="{{ route('tenants.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('All tenants') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <a href="{{ route('tenants.edit', $tenant) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 dark:shadow-none">
                        {{ __('Edit tenant') }}
                    </a>
                @endunless
            </x-page-header>

            <div class="flex flex-wrap items-center gap-3">
                <x-tenant-status-badge :status="$tenant->status" />

                @if ($tenant->move_in_date)
                    <span class="text-xs text-slate-500 dark:text-gray-400">
                        {{ __('Moved in :date', ['date' => $tenant->move_in_date->format('j M Y')]) }}
                    </span>
                @endif

                @if ($tenant->move_out_date)
                    <span class="text-xs text-slate-500 dark:text-gray-400">
                        {{ __('Moved out :date', ['date' => $tenant->move_out_date->format('j M Y')]) }}
                    </span>
                @endif
            </div>

            <div class="grid gap-5 xl:grid-cols-3">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Profile') }}</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Phone') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $tenant->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Email') }}</dt>
                            <dd class="mt-0.5 break-all text-gray-900 dark:text-gray-100">{{ $tenant->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('ID number') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $tenant->id_number ?: '—' }}</dd>
                        </div>
                        @if ($tenant->notes)
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Notes') }}</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-slate-700 dark:text-gray-300">{{ $tenant->notes }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Next of kin') }}</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Name') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $tenant->next_of_kin_name ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Phone') }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $tenant->next_of_kin_phone ?: '—' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Current unit') }}</h2>
                        @if ($tenant->unit && $leases->isNotEmpty())
                            <x-lease-status-badge :status="$activeLease?->status ?? $leases->first()->status" />
                        @endif
                    </div>

                    @if ($tenant->unit)
                        <p class="mt-4 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $tenant->unit->name }}</p>
                        <p class="mt-0.5 text-sm text-slate-500 dark:text-gray-400">
                            {{ $tenant->unit->property?->name ?? '—' }}@if ($tenant->unit->unitType) · {{ $tenant->unit->unitType->name }}@endif
                        </p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-gray-300">
                            {{ __('Monthly rent') }}:
                            <x-money :amount="$activeLease?->monthly_rent ?? $tenant->unit->monthly_rent ?? 0" :currency="$account->currency" :precision="0" />
                        </p>
                    @else
                        <p class="mt-4 text-sm text-slate-500 dark:text-gray-400">{{ __('No unit assigned.') }}</p>
                    @endif

                    @if ($activeLease)
                        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 dark:border-gray-800">
                            <a href="{{ route('leases.show', $activeLease) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                {{ __('Open active lease') }}
                            </a>
                            <a
                                href="{{ route('leases.agreement', $activeLease) }}"
                                data-no-page-loading
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                            >
                                {{ __('Download agreement') }}
                            </a>
                        </div>
                    @endif
                </section>
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Lease & occupancy history') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Every lease recorded for this tenant.') }}</p>
                </div>

                @if ($leases->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-gray-400 sm:px-6">
                        {{ __('No leases have been recorded for this tenant.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Unit') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Period') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Rent') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Deposit') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($leases as $lease)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $lease->unit?->name ?? '—' }}</div>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $lease->unit?->property?->name ?? '—' }}</div>
                                        </td>

                                        <td class="hidden px-3 py-4 text-sm text-slate-600 sm:px-6 md:table-cell dark:text-gray-300">
                                            <div>{{ __('Started :date', ['date' => $lease->starts_on?->format('j M Y') ?? '—']) }}</div>
                                            @if ($lease->ended_on)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ __('Ended :date', ['date' => $lease->ended_on->format('j M Y')]) }}</div>
                                            @elseif ($lease->ends_on)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ __('Planned end :date', ['date' => $lease->ends_on->format('j M Y')]) }}</div>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$lease->monthly_rent" :currency="$account->currency" :precision="0" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            <x-money :amount="$lease->deposit_amount" :currency="$account->currency" :precision="0" />
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-lease-status-badge :status="$lease->status" />
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-3">
                                                <a href="{{ route('leases.show', $lease) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                    {{ __('View lease') }}
                                                </a>
                                                <a href="{{ route('leases.agreement', $lease) }}" data-no-page-loading class="text-sm font-medium text-slate-600 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">
                                                    {{ __('Agreement') }}
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($maintenanceRequests->isNotEmpty())
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent maintenance requests') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Latest issues logged for this tenant.') }}</p>
                        </div>
                        <a href="{{ route('maintenance-requests.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('View all') }}
                        </a>
                    </div>

                    <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                        @foreach ($maintenanceRequests as $maintenanceRequest)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $maintenanceRequest->title }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $maintenanceRequest->unit?->name ?? '—' }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $maintenanceRequest->priority->badgeClasses() }}">{{ $maintenanceRequest->priority->label() }}</span>
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $maintenanceRequest->status->badgeClasses() }}">{{ $maintenanceRequest->status->label() }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
