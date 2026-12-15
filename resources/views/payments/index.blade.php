<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Payments')"
                :subtitle="__('Receipts recorded for :account. Bank and M-Pesa collections will appear here as they are confirmed.', ['account' => $account->name])"
            >
                <a href="{{ route('leases.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('View leases') }}
                </a>
            </x-page-header>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-stat-card :label="__('Settled receipts')" :hint="__('Confirmed money, including voids removed')" tone="green">
                    <x-slot name="value">
                        <x-money :amount="$totals['settled']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card :label="__('Awaiting confirmation')" :hint="__('Pending bank or M-Pesa collections')" tone="amber">
                    <x-slot name="value">
                        <x-money :amount="$totals['pending']" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([
                        ['label' => __('All'), 'value' => null],
                        ['label' => __('Settled'), 'value' => 'settled'],
                        ['label' => __('Pending'), 'value' => 'pending'],
                        ['label' => __('Failed'), 'value' => 'failed'],
                    ] as $filter)
                        <a
                            href="{{ route('payments.index', array_filter(['status' => $filter['value'], 'channel' => $channel])) }}"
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

                <form method="GET" action="{{ route('payments.index') }}" class="flex items-center gap-2">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif

                    <label for="payment-channel-filter" class="text-sm text-slate-500 dark:text-gray-400">{{ __('Channel') }}</label>
                    <x-select-input
                        id="payment-channel-filter"
                        name="channel"
                        class="py-1.5 text-sm"
                        x-on:change="$el.form.submit()"
                    >
                        <option value="">{{ __('All channels') }}</option>
                        @foreach (\App\Enums\PaymentChannel::cases() as $option)
                            <option value="{{ $option->value }}" @selected($channel === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </x-select-input>

                    <noscript>
                        <x-secondary-button type="submit">{{ __('Filter') }}</x-secondary-button>
                    </noscript>
                </form>
            </div>

            @if ($payments->isEmpty())
                <x-empty-state
                    :title="__('No payments found')"
                    :description="$status || $channel
                        ? __('Try a different status or channel filter.')
                        : __('Record a payment from an invoice to see the receipt here.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                        </svg>
                    </x-slot>

                    @if (! $status && ! $channel)
                        <a href="{{ route('leases.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                            {{ __('Go to leases') }}
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Receipt') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Tenant') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Invoice') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Date') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('Method') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('Channel') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Amount') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($payments as $payment)
                                    <tr @class([
                                        'transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40',
                                        'opacity-60' => $payment->isVoided() || $payment->isFailed(),
                                    ])>
                                        <td class="px-3 py-4 sm:px-6">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $payment->number }}</div>
                                            @if ($payment->reference)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $payment->reference }}</div>
                                            @elseif ($payment->provider_reference)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $payment->provider_reference }}</div>
                                            @endif
                                            @if ($payment->failure_reason)
                                                <div class="text-xs text-rose-600 dark:text-rose-400">{{ $payment->failure_reason }}</div>
                                            @endif
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            <div class="text-sm text-slate-700 dark:text-gray-300">{{ $payment->invoice?->lease?->tenant?->name ?? '—' }}</div>
                                            <div class="text-xs text-slate-500 dark:text-gray-400">{{ $payment->invoice?->lease?->unit?->name ?? '—' }}</div>
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 lg:table-cell">
                                            @if ($payment->invoice)
                                                <a href="{{ route('invoices.show', $payment->invoice) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                    {{ $payment->invoice->number }}
                                                </a>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">—</span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">
                                            {{ $payment->paid_on?->format('j M Y') ?? '—' }}
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 xl:table-cell dark:text-gray-300">
                                            {{ $payment->method->label() }}
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 sm:px-6 xl:table-cell">
                                            <x-payment-channel-badge :channel="$payment->channel" />
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-payment-status-badge :payment="$payment" />
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-right text-sm font-semibold text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$payment->amount" :currency="$account->currency" />
                                        </td>

                                        <td class="px-3 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-3">
                                                @if ($payment->isSettled())
                                                    <a href="{{ route('payments.receipt', $payment) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                        {{ __('Receipt') }}
                                                    </a>
                                                @endif

                                                @if ($payment->invoice)
                                                    <a href="{{ route('invoices.show', $payment->invoice) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                                                        {{ __('Invoice') }}
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
