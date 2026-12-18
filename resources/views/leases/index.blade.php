<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Leases')"
                :subtitle="__('Active and past tenancies in :account, with deposits and rent invoices.', ['account' => $account->name])"
            >
                <a
                    href="{{ route('leases.report', array_filter(['status' => $status, 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <a href="{{ route('tenants.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Lease a unit') }}
                    </a>
                @endunless
            </x-page-header>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([
                        ['label' => __('All'), 'value' => null],
                        ['label' => __('Active'), 'value' => 'active'],
                        ['label' => __('Ended'), 'value' => 'ended'],
                    ] as $filter)
                        <a
                            href="{{ route('leases.index', array_filter(['status' => $filter['value'], 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                                'bg-slate-900 text-white dark:bg-gray-100 dark:text-gray-900' => $status === $filter['value'],
                                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' => $status !== $filter['value'],
                            ])
                        >
                            {{ $filter['label'] }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-date-range-filter
                        :action="route('leases.index')"
                        :from="$from"
                        :to="$to"
                        :filters="['status' => $status, 'q' => $search]"
                        input-id="lease-dates"
                    />

                    <x-list-search
                        :action="route('leases.index')"
                        :value="$search"
                        :filters="['status' => $status, 'from' => $from, 'to' => $to]"
                        input-id="lease-search"
                        :placeholder="__('Tenant, unit, property or invoice')"
                    />
                </div>
            </div>

            @if ($leases->isEmpty())
                <x-empty-state
                    :title="$search !== '' || $status !== null || $from !== null || $to !== null ? __('No leases match these filters') : __('No leases yet')"
                    :description="$search !== '' || $status !== null || $from !== null || $to !== null
                        ? __('Try another search, status or date range.')
                        : __('Assign a tenant to a vacant unit to start a lease and issue the deposit and rent invoices.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </x-slot>

                    @if ($search !== '' || $status !== null || $from !== null || $to !== null)
                        <a href="{{ route('leases.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                            {{ __('Clear filters') }}
                        </a>
                    @else
                        <a href="{{ route('tenants.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                            {{ __('Go to tenants') }}
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Tenant') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Unit') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Rent') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Deposit') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('Started') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Outstanding') }}</th>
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
                                            <a href="{{ route('leases.show', $lease) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $lease->tenant?->name ?? __('Removed tenant') }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $lease->tenant?->phone ?? '—' }}</div>
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            <div class="text-sm text-slate-700 dark:text-gray-300">{{ $lease->unit?->name ?? '—' }}</div>
                                            <div class="text-xs text-slate-500 dark:text-gray-400">{{ $lease->unit?->property?->name ?? '—' }}</div>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$lease->monthly_rent" :currency="$account->currency" :precision="0" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            @if ((float) $lease->deposit_amount > 0)
                                                <x-money :amount="$lease->deposit_amount" :currency="$account->currency" :precision="0" />
                                            @else
                                                <span class="text-slate-400 dark:text-gray-500">{{ __('None') }}</span>
                                            @endif
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 xl:table-cell dark:text-gray-300">
                                            {{ $lease->starts_on?->format('j M Y') ?? '—' }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm sm:px-6">
                                            @php($outstanding = $lease->outstandingBalance())
                                            @if ($outstanding > 0)
                                                <span class="font-semibold text-rose-600 dark:text-rose-400"><x-money :amount="$outstanding" :currency="$account->currency" :precision="0" /></span>
                                            @else
                                                <span class="text-slate-400 dark:text-gray-500">{{ __('Settled') }}</span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-lease-status-badge :status="$lease->status" />
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <a
                                                href="{{ route('leases.show', $lease) }}"
                                                class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                                            >
                                                {{ __('Open') }}
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                                                </svg>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $leases->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
