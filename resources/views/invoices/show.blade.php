<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-5xl space-y-6">
            <nav class="flex items-center gap-1.5 text-sm text-slate-500 dark:text-gray-400" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('invoices.index') }}" class="hover:text-slate-900 dark:hover:text-gray-200">{{ __('Invoices') }}</a>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('leases.show', $invoice->lease_id) }}" class="truncate hover:text-slate-900 dark:hover:text-gray-200">{{ $invoice->lease?->tenant?->name ?? __('Lease') }}</a>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="text-slate-700 dark:text-gray-300">{{ $invoice->number }}</span>
            </nav>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $invoice->number }}</h1>
                            <x-invoice-status-badge :invoice="$invoice" />
                        </div>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">
                            {{ $invoice->type->label() }}
                            @if ($invoice->period_start)
                                · {{ $invoice->period_start->format('j M Y') }} – {{ $invoice->period_end?->format('j M Y') }}
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                            {{ $invoice->lease?->tenant?->name ?? '—' }}
                            @if ($invoice->lease?->unit)
                                · {{ $invoice->lease->unit->name }}@if ($invoice->lease->unit->property), {{ $invoice->lease->unit->property->name }}@endif
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('invoices.pdf', $invoice) }}"
                            data-no-page-loading
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            {{ __('Download PDF') }}
                        </a>

                        @can('recordPayment', $invoice)
                            @unless (session()->has('impersonator_id'))
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'invoice-payment')"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 dark:shadow-none"
                                >
                                    {{ __('Record payment') }}
                                </button>
                            @endunless
                        @endcan

                        @can('void', $invoice)
                            @unless (session()->has('impersonator_id'))
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'invoice-void')"
                                    class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70"
                                >
                                    {{ __('Void') }}
                                </button>
                            @endunless
                        @endcan
                    </div>
                </div>

                @if ($invoice->isVoided())
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-gray-800/60 dark:text-gray-400">
                        {{ __('Voided :date', ['date' => $invoice->voided_at?->format('j M Y')]) }}@if ($invoice->void_reason) · {{ $invoice->void_reason }}@endif
                    </p>
                @endif
            </div>

            <div class="grid gap-5 lg:grid-cols-3">
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none lg:col-span-2">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Line items') }}</h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Description') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($invoice->lines as $line)
                                    <tr>
                                        <td class="px-5 py-4 text-sm text-slate-700 sm:px-6 dark:text-gray-300">{{ $line->description }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$line->amount" :currency="$account->currency" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Summary') }}</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600 dark:text-gray-400">{{ __('Issued') }}</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $invoice->issued_on->format('j M Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600 dark:text-gray-400">{{ __('Due') }}</dt>
                            <dd class="font-medium {{ $invoice->isOverdue() ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $invoice->due_on->format('j M Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-gray-800">
                            <dt class="text-slate-600 dark:text-gray-400">{{ __('Total') }}</dt>
                            <dd class="font-semibold text-gray-900 dark:text-gray-100"><x-money :amount="$invoice->total_amount" :currency="$account->currency" /></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600 dark:text-gray-400">{{ __('Paid') }}</dt>
                            <dd class="font-medium text-emerald-600 dark:text-emerald-400"><x-money :amount="$invoice->amount_paid" :currency="$account->currency" /></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-600 dark:text-gray-400">{{ __('Balance') }}</dt>
                            <dd class="font-semibold text-gray-900 dark:text-gray-100"><x-money :amount="$invoice->balance()" :currency="$account->currency" /></dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Payments') }}</h2>

                    <a href="{{ route('payments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                        {{ __('All payments') }}
                    </a>
                </div>

                @if ($payments->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-gray-400 sm:px-6">
                        {{ __('No payments have been recorded for this invoice.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Receipt') }}</th>
                                    <th scope="col" class="hidden px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Method') }}</th>
                                    <th scope="col" class="hidden px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Channel') }}</th>
                                    <th scope="col" class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Paid on') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Amount') }}</th>
                                    <th scope="col" class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($payments as $payment)
                                    <tr @class(['opacity-60' => $payment->isVoided() || $payment->isFailed()])>
                                        <td class="px-5 py-4 sm:px-6">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $payment->number }}</div>
                                            @if ($payment->isVoided())
                                                <div class="text-xs text-rose-600 dark:text-rose-400">{{ __('Voided') }}@if ($payment->void_reason) · {{ $payment->void_reason }}@endif</div>
                                            @elseif ($payment->reference)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $payment->reference }}</div>
                                            @elseif ($payment->provider_reference)
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $payment->provider_reference }}</div>
                                            @endif
                                            @if ($payment->failure_reason)
                                                <div class="text-xs text-rose-600 dark:text-rose-400">{{ $payment->failure_reason }}</div>
                                            @endif
                                        </td>
                                        <td class="hidden px-5 py-4 text-sm text-slate-600 sm:px-6 md:table-cell dark:text-gray-300">{{ $payment->method->label() }}</td>
                                        <td class="hidden whitespace-nowrap px-5 py-4 sm:px-6 lg:table-cell">
                                            <x-payment-channel-badge :channel="$payment->channel" />
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 sm:px-6">
                                            <x-payment-status-badge :payment="$payment" />
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">{{ $payment->paid_on->format('j M Y') }}</td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$payment->amount" :currency="$account->currency" />
                                        </td>
                                        <td class="px-5 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-2">
                                                @if ($payment->isSettled())
                                                    <a href="{{ route('payments.receipt', $payment) }}" data-no-page-loading class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                        {{ __('Receipt') }}
                                                    </a>
                                                @endif

                                                @if ($payment->isSettled() && ! $payment->isVoided())
                                                    @unless (session()->has('impersonator_id'))
                                                        <button
                                                            type="button"
                                                            x-on:click="$dispatch('open-modal', 'payment-void-{{ $payment->id }}')"
                                                            class="text-sm font-medium text-rose-600 hover:text-rose-500 dark:text-rose-400"
                                                        >
                                                            {{ __('Void') }}
                                                        </button>
                                                    @endunless
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($payments->hasPages())
                        <div class="border-t border-slate-100 px-6 py-4 dark:border-gray-800">{{ $payments->links() }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        @can('recordPayment', $invoice)
            <x-form-modal
                name="invoice-payment"
            :title="__('Record a payment')"
            :subtitle="__('Balance due :amount.', ['amount' => \App\Support\Money::format($invoice->balance(), $account->currency, 2)])"
            :show="old('_modal') === 'invoice-payment'"
        >
            <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="space-y-6">
                @csrf

                <input type="hidden" name="_modal" value="invoice-payment">

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="payment-amount" :value="__('Amount (:currency)', ['currency' => $account->currency])" required />
                        <x-text-input id="payment-amount" name="amount" type="number" min="0.01" max="{{ $invoice->balance() }}" step="0.01" class="mt-1 block w-full" :value="old('amount', $invoice->balance())" required />
                        <x-input-error class="mt-2" :messages="$errors->get('amount')" />
                    </div>

                    <div>
                        <x-input-label for="payment-date" :value="__('Paid on')" required />
                        <x-text-input id="payment-date" name="paid_on" type="date" class="mt-1 block w-full" :value="old('paid_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" required />
                        <x-input-error class="mt-2" :messages="$errors->get('paid_on')" />
                    </div>

                    <div>
                        <x-input-label for="payment-method" :value="__('Method')" required />
                        <x-select-input id="payment-method" name="method" class="mt-1 block w-full">
                            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error class="mt-2" :messages="$errors->get('method')" />
                    </div>

                    <div>
                        <x-input-label for="payment-reference" :value="__('Reference')" />
                        <x-text-input id="payment-reference" name="reference" type="text" class="mt-1 block w-full" :value="old('reference')" placeholder="{{ __('Transaction code') }}" />
                        <x-input-error class="mt-2" :messages="$errors->get('reference')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="payment-notes" :value="__('Notes')" />
                    <x-textarea-input id="payment-notes" name="notes" class="mt-1 block w-full" rows="2">{{ old('notes') }}</x-textarea-input>
                    <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-primary-button>{{ __('Record payment') }}</x-primary-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'invoice-payment')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>
    @endcan

    @can('void', $invoice)
        <x-form-modal
            name="invoice-void"
            :title="__('Void invoice :number?', ['number' => $invoice->number])"
            :subtitle="__('The invoice stays on record but is excluded from balances.')"
            :show="old('_modal') === 'invoice-void'"
        >
            <form method="POST" action="{{ route('invoices.void', $invoice) }}" class="space-y-6">
                @csrf
                @method('PATCH')

                <input type="hidden" name="_modal" value="invoice-void">

                <div>
                    <x-input-label for="invoice-void-reason" :value="__('Reason')" />
                    <x-text-input id="invoice-void-reason" name="reason" type="text" class="mt-1 block w-full" :value="old('reason')" placeholder="{{ __('Optional') }}" />
                    <x-input-error class="mt-2" :messages="$errors->get('reason')" />
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-danger-button>{{ __('Void invoice') }}</x-danger-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'invoice-void')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>
    @endcan

    @foreach ($payments as $payment)
        @if (! $payment->isVoided())
            <x-form-modal
                :name="'payment-void-'.$payment->id"
                :title="__('Void payment :number?', ['number' => $payment->number])"
                :subtitle="__('The invoice balance will reopen.')"
                :show="old('_modal') === 'payment-void-'.$payment->id"
            >
                <form method="POST" action="{{ route('payments.void', $payment) }}" class="space-y-6">
                    @csrf
                    @method('PATCH')

                    <input type="hidden" name="_modal" value="{{ 'payment-void-'.$payment->id }}">

                    <div>
                        <x-input-label :for="'payment-void-reason-'.$payment->id" :value="__('Reason')" />
                        <x-text-input :id="'payment-void-reason-'.$payment->id" name="reason" type="text" class="mt-1 block w-full" placeholder="{{ __('Optional') }}" />
                        <x-input-error class="mt-2" :messages="$errors->get('reason')" />
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                        <x-danger-button>{{ __('Void payment') }}</x-danger-button>

                        <button type="button" x-on:click="$dispatch('close-modal', @js('payment-void-'.$payment->id))" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                            {{ __('Cancel') }}
                        </button>
                    </div>
                </form>
            </x-form-modal>
        @endif
    @endforeach
    @endunless
</x-app-layout>
