<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Payments')"
                :subtitle="__('Select a tenant, record what they paid, and the ledger clears their oldest invoices first.')"
            >
                <a
                    href="{{ route('payments.report', array_filter(['status' => $status, 'channel' => $channel, 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                @if ($tenants->isNotEmpty())
                    @unless (session()->has('impersonator_id'))
                        <button
                            type="button"
                            x-on:click="$dispatch('open-modal', 'payment-create')"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            {{ __('Record payment') }}
                        </button>
                    @endunless
                @endif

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
                            href="{{ route('payments.index', array_filter(['status' => $filter['value'], 'channel' => $channel, 'q' => $search, 'from' => $from, 'to' => $to], fn ($value): bool => $value !== null && $value !== '')) }}"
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
                        :action="route('payments.index')"
                        :from="$from"
                        :to="$to"
                        :filters="['status' => $status, 'channel' => $channel, 'q' => $search]"
                        input-id="payment-dates"
                    />

                    <form method="GET" action="{{ route('payments.index') }}" class="flex items-center gap-2">
                    @if ($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    @if ($search !== '')
                        <input type="hidden" name="q" value="{{ $search }}">
                    @endif
                    @if ($from !== null)
                        <input type="hidden" name="from" value="{{ $from }}">
                    @endif
                    @if ($to !== null)
                        <input type="hidden" name="to" value="{{ $to }}">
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

                    <x-list-search
                        :action="route('payments.index')"
                        :value="$search"
                        :filters="['status' => $status, 'channel' => $channel, 'from' => $from, 'to' => $to]"
                        input-id="payment-search"
                        :placeholder="__('Receipt, invoice, tenant or reference')"
                    />
                </div>
            </div>

            @if ($payments->isEmpty())
                <x-empty-state
                    :title="__('No payments found')"
                    :description="$status || $channel || $search !== '' || $from !== null || $to !== null
                        ? __('Try a different search, status, channel or date range.')
                        : __('Record a tenant payment and its receipt will appear here.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                        </svg>
                    </x-slot>

                    @if ($status || $channel || $search !== '' || $from !== null || $to !== null)
                        <a href="{{ route('payments.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                            {{ __('Clear filters') }}
                        </a>
                    @elseif ($tenants->isNotEmpty())
                        @unless (session()->has('impersonator_id'))
                            <button type="button" x-on:click="$dispatch('open-modal', 'payment-create')" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                                {{ __('Record payment') }}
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
                                                    <a href="{{ route('payments.receipt', $payment) }}" data-no-page-loading class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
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

    @if ($tenants->isNotEmpty())
        @unless (session()->has('impersonator_id'))
            <x-form-modal
                name="payment-create"
                :title="__('Record a payment')"
                :subtitle="__('Choose the tenant and the amount paid. The oldest open invoices are cleared first.')"
                :show="old('_modal') === 'payment-create'"
            >
            <form
                method="POST"
                action="{{ route('payments.store') }}"
                class="space-y-6"
                x-data="{
                    balances: {{ \Illuminate\Support\Js::from($tenants->pluck('outstanding', 'id')) }},
                    tenant: {{ \Illuminate\Support\Js::from((string) old('tenant_id')) }},
                    amount: {{ \Illuminate\Support\Js::from((string) old('amount')) }},
                    currency: {{ \Illuminate\Support\Js::from($account->currency) }},
                    get outstanding() {
                        return Number(this.balances[this.tenant] ?? 0);
                    },
                    get remaining() {
                        return Math.max(this.outstanding - Number(this.amount || 0), 0);
                    },
                    money(value) {
                        return new Intl.NumberFormat('en-KE', {
                            style: 'currency',
                            currency: this.currency,
                            maximumFractionDigits: 0,
                        }).format(Number(value || 0));
                    },
                    syncAmount() {
                        this.amount = this.outstanding > 0 ? this.outstanding.toFixed(2) : '';
                    },
                }"
            >
                @csrf

                <input type="hidden" name="_modal" value="payment-create">

                <div>
                    <x-input-label for="tenant-payment-tenant" :value="__('Tenant')" required />
                    <x-select-input
                        id="tenant-payment-tenant"
                        name="tenant_id"
                        class="mt-1 block w-full"
                        x-model="tenant"
                        x-on:change="syncAmount()"
                        required
                    >
                        <option value="">{{ __('Select a tenant with an open balance') }}</option>
                        @foreach ($tenants as $option)
                            <option value="{{ $option['id'] }}" @selected((string) old('tenant_id') === (string) $option['id'])>
                                {{ $option['name'] }} — {{ \App\Support\Money::format($option['outstanding'], $account->currency, 0) }} {{ __('outstanding') }}
                            </option>
                        @endforeach
                    </x-select-input>
                    <x-input-error class="mt-2" :messages="$errors->get('tenant_id')" />
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="tenant-payment-amount" :value="__('Amount (:currency)', ['currency' => $account->currency])" required />
                        <x-text-input
                            id="tenant-payment-amount"
                            name="amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            class="mt-1 block w-full"
                            x-model="amount"
                            x-bind:max="outstanding > 0 ? outstanding : null"
                            :value="old('amount')"
                            required
                        />
                        <x-input-error class="mt-2" :messages="$errors->get('amount')" />
                    </div>

                    <div>
                        <x-input-label for="tenant-payment-date" :value="__('Paid on')" required />
                        <x-text-input id="tenant-payment-date" name="paid_on" type="date" class="mt-1 block w-full" :value="old('paid_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" required />
                        <x-input-error class="mt-2" :messages="$errors->get('paid_on')" />
                    </div>

                    <div>
                        <x-input-label for="tenant-payment-method" :value="__('Method')" required />
                        <x-select-input id="tenant-payment-method" name="method" class="mt-1 block w-full">
                            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error class="mt-2" :messages="$errors->get('method')" />
                    </div>

                    <div>
                        <x-input-label for="tenant-payment-reference" :value="__('Reference')" />
                        <x-text-input id="tenant-payment-reference" name="reference" type="text" class="mt-1 block w-full" :value="old('reference')" placeholder="{{ __('Transaction code') }}" />
                        <x-input-error class="mt-2" :messages="$errors->get('reference')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="tenant-payment-notes" :value="__('Notes')" />
                    <x-textarea-input id="tenant-payment-notes" name="notes" class="mt-1 block w-full" rows="2">{{ old('notes') }}</x-textarea-input>
                    <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                </div>

                <div
                    x-show="tenant"
                    x-cloak
                    class="space-y-2 rounded-lg bg-slate-50 px-4 py-3 text-sm dark:bg-gray-800/60"
                >
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-600 dark:text-gray-400">{{ __('Outstanding') }}</span>
                        <span class="font-semibold tabular-nums" x-text="money(outstanding)"></span>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-600 dark:text-gray-400">{{ __('After this payment') }}</span>
                        <span
                            class="font-semibold tabular-nums"
                            x-bind:class="remaining <= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-900 dark:text-gray-100'"
                            x-text="money(remaining)"
                        ></span>
                    </div>

                    <p x-show="Number(amount || 0) > outstanding" class="text-xs text-rose-600 dark:text-rose-400">
                        {{ __('That is more than the outstanding balance.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-primary-button>{{ __('Record payment') }}</x-primary-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'payment-create')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>
        @endunless
    @endif
</x-app-layout>
