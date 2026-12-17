<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Invoices')"
                :subtitle="__('Find charges by invoice number, tenant, unit or property.')"
            >
                <a
                    href="{{ route('invoices.report', array_filter(['status' => $status, 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                <a href="{{ route('leases.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('View leases') }}
                </a>
            </x-page-header>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([
                        ['label' => __('All'), 'value' => null],
                        ['label' => __('Issued'), 'value' => \App\Enums\InvoiceStatus::Issued->value],
                        ['label' => __('Partial'), 'value' => \App\Enums\InvoiceStatus::Partial->value],
                        ['label' => __('Paid'), 'value' => \App\Enums\InvoiceStatus::Paid->value],
                        ['label' => __('Void'), 'value' => \App\Enums\InvoiceStatus::Void->value],
                    ] as $filter)
                        <a
                            href="{{ route('invoices.index', array_filter(['status' => $filter['value'], 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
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
                        :action="route('invoices.index')"
                        :from="$from"
                        :to="$to"
                        :filters="['status' => $status, 'q' => $search]"
                        input-id="invoice-dates"
                    />

                    <x-list-search
                        :action="route('invoices.index')"
                        :value="$search"
                        :filters="['status' => $status, 'from' => $from, 'to' => $to]"
                        input-id="invoice-search"
                        :placeholder="__('Invoice, tenant, unit or property')"
                    />
                </div>
            </div>

            @if ($invoices->isEmpty())
                <x-empty-state
                    :title="$search !== '' || $status !== null || $from !== null || $to !== null ? __('No invoices match these filters') : __('No invoices yet')"
                    :description="$search !== '' || $status !== null || $from !== null || $to !== null
                        ? __('Try a different search, status or date range.')
                        : __('Invoices created for leases will appear here.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3.75h7.5l4.5 4.5v12a1.5 1.5 0 01-1.5 1.5h-13.5a1.5 1.5 0 01-1.5-1.5v-15a1.5 1.5 0 011.5-1.5h3zm7.5 0v4.5h4.5M8.25 12h7.5m-7.5 3.75h7.5" />
                        </svg>
                    </x-slot>

                    @if ($search !== '' || $status !== null || $from !== null || $to !== null)
                        <a href="{{ route('invoices.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                            {{ __('Clear filters') }}
                        </a>
                    @else
                        <a href="{{ route('leases.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            {{ __('View leases') }}
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Invoice') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Tenant') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Due') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Amount') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Balance') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($invoices as $invoice)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-4 py-4 sm:px-6">
                                            <a href="{{ route('invoices.show', $invoice) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                {{ $invoice->number }}
                                            </a>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $invoice->type->label() }}</p>
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $invoice->tenant?->name ?? __('Removed tenant') }}</div>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                                {{ $invoice->lease?->unit?->name ?? '—' }}@if ($invoice->lease?->unit?->property) · {{ $invoice->lease->unit->property->name }}@endif
                                            </div>
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 md:table-cell dark:text-gray-300">{{ $invoice->due_on->format('j M Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$invoice->total_amount" :currency="$account->currency" :precision="0" />
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 text-right text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            <x-money :amount="$invoice->balance()" :currency="$account->currency" :precision="0" />
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 sm:px-6"><x-invoice-status-badge :invoice="$invoice" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
