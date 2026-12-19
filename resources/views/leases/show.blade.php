<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <nav class="flex items-center gap-1.5 text-sm text-slate-500 dark:text-gray-400" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('leases.index') }}" class="hover:text-slate-900 dark:hover:text-gray-200">{{ __('Leases') }}</a>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="truncate text-slate-700 dark:text-gray-300">{{ $lease->tenant?->name ?? __('Lease') }}</span>
            </nav>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $lease->tenant?->name ?? __('Removed tenant') }}</h1>
                            <x-lease-status-badge :status="$lease->status" />
                        </div>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">
                            {{ $lease->unit?->name ?? '—' }}@if ($lease->unit?->property) · {{ $lease->unit->property->name }}@endif
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">
                            {{ __('Lease started :date', ['date' => $lease->starts_on?->format('j M Y') ?? '—']) }}
                            @if ($lease->ends_on)
                                · {{ __('planned end :date', ['date' => $lease->ends_on->format('j M Y')]) }}
                            @endif
                            @if ($lease->ended_on)
                                · {{ __('ended :date', ['date' => $lease->ended_on->format('j M Y')]) }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('leases.agreement', $lease) }}"
                            data-no-page-loading
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            {{ __('Download agreement') }}
                        </a>

                        @unless (session()->has('impersonator_id'))
                            @if ($lease->isActive())
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'lease-terms')"
                                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                                >
                                    {{ __('Edit terms') }}
                                </button>

                                <form method="POST" action="{{ route('leases.rent-invoices.store', $lease) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 dark:shadow-none"
                                    >
                                        {{ __('Issue rent invoice') }}
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'lease-end')"
                                    class="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-950/70"
                                >
                                    {{ __('End lease') }}
                                </button>
                            @elseif ((float) $lease->deposit_amount > 0 && $lease->depositHeld() > 0 && ! $lease->hasRefundBeenPaid())
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'lease-refund')"
                                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 dark:shadow-none"
                                >
                                    {{ __('Record refund') }}
                                </button>
                            @endif
                        @endunless
                    </div>
                </div>

                @if ($lease->isActive() && $nextPeriod)
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-gray-800/60 dark:text-gray-400">
                        {{ __('Next rent invoice will cover :period, due :due.', ['period' => $nextPeriod['start']->format('F Y'), 'due' => $nextPeriod['due']->format('j M Y')]) }}
                    </p>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card :label="__('Monthly rent')" tone="indigo">
                    <x-slot name="value">
                        <x-money :amount="$lease->monthly_rent" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Deposit collected')"
                    :hint="$lease->hasRefundBeenPaid() ? __('Refunded :amount', ['amount' => \App\Support\Money::format((float) $lease->deposit_refund_amount, $account->currency, 0)]) : __('Refundable at move-out')"
                    tone="violet"
                >
                    <x-slot name="value">
                        <x-money :amount="$lease->depositHeld()" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="$lease->hasRefundBeenPaid() ? __('Deposit refunded') : __('Refund due')"
                    :hint="$lease->isActive() ? __('Available once the lease ends') : __('After :amount damages', ['amount' => \App\Support\Money::format((float) $lease->damage_amount, $account->currency, 0)])"
                    tone="green"
                >
                    <x-slot name="value">
                        <x-money :amount="$lease->hasRefundBeenPaid() ? (float) $lease->deposit_refund_amount : $lease->refundDue()" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>

                <x-stat-card :label="__('Outstanding')" tone="amber">
                    <x-slot name="value">
                        <x-money :amount="$lease->outstandingBalance()" :currency="$account->currency" :precision="0" />
                    </x-slot>
                </x-stat-card>
            </div>

            @if ($lease->uncoveredDamages() > 0)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-300">
                    {{ __('Damages exceed the deposit collected by :amount. The uncovered balance is not invoiced.', ['amount' => \App\Support\Money::format($lease->uncoveredDamages(), $account->currency, 2)]) }}
                </div>
            @endif

            @if (! $lease->isActive() && (float) $lease->deposit_amount > 0)
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Deposit settlement') }}</h2>

                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Deposit collected') }}</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100"><x-money :amount="$lease->depositHeld()" :currency="$account->currency" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Damages deducted') }}</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100"><x-money :amount="$lease->damage_amount" :currency="$account->currency" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Refund due') }}</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100"><x-money :amount="$lease->refundDue()" :currency="$account->currency" /></dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Refund status') }}</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                                @if ($lease->hasRefundBeenPaid())
                                    {{ __(':amount refunded :date', ['amount' => \App\Support\Money::format((float) $lease->deposit_refund_amount, $account->currency, 2), 'date' => $lease->deposit_refunded_on->format('j M Y')]) }}
                                @else
                                    <span class="text-amber-600 dark:text-amber-400">{{ __('Awaiting refund') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    @if ($lease->damage_notes)
                        <div class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600 dark:bg-gray-800/60 dark:text-gray-400">
                            <span class="font-medium text-slate-700 dark:text-gray-300">{{ __('Damage notes') }}:</span> {{ $lease->damage_notes }}
                        </div>
                    @endif

                    @if ($lease->hasRefundBeenPaid() && $lease->refund_reference)
                        <p class="mt-3 text-xs text-slate-500 dark:text-gray-400">
                            {{ __('Refunded via :method · ref :reference', ['method' => $lease->refund_method?->label() ?? '—', 'reference' => $lease->refund_reference]) }}
                        </p>
                    @endif
                </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Invoices') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Security deposit and rent invoices issued for this lease.') }}</p>
                </div>

                @if ($invoices->isEmpty())
                    <div class="px-5 py-8 text-center text-sm text-slate-500 dark:text-gray-400 sm:px-6">
                        {{ __('No invoices have been issued yet.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Invoice') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Period') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Total') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Paid') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($invoices as $invoice)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <a href="{{ route('invoices.show', $invoice) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $invoice->number }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $invoice->type->label() }}</div>
                                        </td>

                                        <td class="hidden px-3 py-4 text-sm text-slate-600 sm:px-6 md:table-cell dark:text-gray-300">
                                            @if ($invoice->period_start)
                                                {{ $invoice->period_start->format('M Y') }}
                                            @else
                                                {{ __('One-off') }}
                                            @endif
                                            <div class="text-xs text-slate-500 dark:text-gray-400">{{ __('Due :date', ['date' => $invoice->due_on->format('j M Y')]) }}</div>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$invoice->total_amount" :currency="$account->currency" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            <x-money :amount="$invoice->amount_paid" :currency="$account->currency" />
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-invoice-status-badge :invoice="$invoice" />
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <a href="{{ route('invoices.show', $invoice) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                {{ __('View') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($invoices->hasPages())
                        <div class="border-t border-slate-100 px-6 py-4 dark:border-gray-800">{{ $invoices->links() }}</div>
                    @endif
                @endif
            </div>

            @if ($lease->notes)
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 text-sm text-slate-600 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:shadow-none sm:p-6">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Notes') }}</h2>
                    <p class="mt-2 whitespace-pre-line">{{ $lease->notes }}</p>
                </div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        @if ($lease->isActive())
            <x-form-modal
                name="lease-terms"
            :title="__('Edit lease terms')"
            :subtitle="__('Rent changes apply to future invoices. The deposit locks once a payment is recorded.')"
            :show="old('_modal') === 'lease-terms'"
        >
            <form method="POST" action="{{ route('leases.update', $lease) }}" class="space-y-6">
                @csrf
                @method('PATCH')

                <input type="hidden" name="_modal" value="lease-terms">

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="lease-rent" :value="__('Monthly rent (:currency)', ['currency' => $account->currency])" required />
                        <x-text-input id="lease-rent" name="monthly_rent" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('monthly_rent', $lease->monthly_rent)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('monthly_rent')" />
                    </div>

                    <div>
                        <x-input-label for="lease-deposit" :value="__('Security deposit (:currency)', ['currency' => $account->currency])" />
                        <x-text-input id="lease-deposit" name="deposit_amount" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('deposit_amount', $lease->deposit_amount)" @disabled($depositLocked) />
                        @if ($depositLocked)
                            <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ __('Locked because a deposit payment has been recorded.') }}</p>
                        @endif
                        <x-input-error class="mt-2" :messages="$errors->get('deposit_amount')" />
                    </div>

                    <div>
                        <x-input-label for="lease-ends-on" :value="__('Planned end date')" />
                        <x-text-input id="lease-ends-on" name="ends_on" type="date" class="mt-1 block w-full" :value="old('ends_on', $lease->ends_on?->format('Y-m-d'))" />
                        <x-input-error class="mt-2" :messages="$errors->get('ends_on')" />
                    </div>

                    <div>
                        <x-input-label for="lease-notes" :value="__('Notes')" />
                        <x-textarea-input id="lease-notes" name="notes" class="mt-1 block w-full" rows="2">{{ old('notes', $lease->notes) }}</x-textarea-input>
                        <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-primary-button>{{ __('Save changes') }}</x-primary-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'lease-terms')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>

        <x-form-modal
            name="lease-end"
            :title="__('End the lease for :tenant?', ['tenant' => $lease->tenant?->name])"
            :subtitle="__('The unit will be marked vacant and the deposit settlement recorded.')"
            :show="old('_modal') === 'lease-end'"
        >
            <form
                method="POST"
                action="{{ route('leases.end', $lease) }}"
                class="space-y-6"
                x-data="{
                    held: {{ (float) $lease->depositHeld() }},
                    damages: {{ (float) old('damage_amount', 0) }},
                    refundNow: {{ old('refund_now') ? 'true' : 'false' }},
                    get refund() {
                        return Math.max(0, Math.round((this.held - this.damages) * 100) / 100);
                    },
                }"
            >
                @csrf
                @method('PATCH')

                <input type="hidden" name="_modal" value="lease-end">

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="lease-move-out" :value="__('Move-out date')" required />
                        <x-text-input id="lease-move-out" name="move_out_date" type="date" class="mt-1 block w-full" :value="old('move_out_date', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" required />
                        <x-input-error class="mt-2" :messages="$errors->get('move_out_date')" />
                    </div>

                    <div>
                        <x-input-label for="lease-damages" :value="__('Damages (:currency)', ['currency' => $account->currency])" />
                        <x-text-input id="lease-damages" name="damage_amount" type="number" min="0" step="0.01" class="mt-1 block w-full" x-model.number="damages" x-on:input="if (damages < 0) damages = 0" />
                        <x-input-error class="mt-2" :messages="$errors->get('damage_amount')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="lease-damage-notes" :value="__('Damage notes')" />
                    <x-textarea-input id="lease-damage-notes" name="damage_notes" class="mt-1 block w-full" rows="2">{{ old('damage_notes') }}</x-textarea-input>
                    <x-input-error class="mt-2" :messages="$errors->get('damage_notes')" />
                </div>

                <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm dark:bg-gray-800/60">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-slate-600 dark:text-gray-400">{{ __('Deposit collected') }}</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="held.toLocaleString('en-KE', { minimumFractionDigits: 2 })"></span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-3">
                        <span class="text-slate-600 dark:text-gray-400">{{ __('Refund due') }}</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400" x-text="refund.toLocaleString('en-KE', { minimumFractionDigits: 2 })"></span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 dark:text-gray-400" x-show="damages > held" x-cloak>
                        {{ __('Damages exceed the deposit; no refund is owed.') }}
                    </p>
                </div>

                <div class="rounded-lg border border-slate-200 p-4 dark:border-gray-700">
                    <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="refund_now" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900" x-model="refundNow" @checked(old('refund_now'))>
                        {{ __('Refund the deposit now') }}
                    </label>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2" x-show="refundNow" x-cloak>
                        <div>
                            <x-input-label for="lease-refunded-on" :value="__('Refund date')" />
                            <x-text-input id="lease-refunded-on" name="refunded_on" type="date" class="mt-1 block w-full" :value="old('refunded_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" />
                            <x-input-error class="mt-2" :messages="$errors->get('refunded_on')" />
                        </div>

                        <div>
                            <x-input-label for="lease-refund-method" :value="__('Refund method')" />
                            <x-select-input id="lease-refund-method" name="refund_method" class="mt-1 block w-full">
                                <option value="">{{ __('Select a method') }}</option>
                                @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                    <option value="{{ $method->value }}" @selected(old('refund_method') === $method->value)>{{ $method->label() }}</option>
                                @endforeach
                            </x-select-input>
                            <x-input-error class="mt-2" :messages="$errors->get('refund_method')" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="lease-refund-reference" :value="__('Reference')" />
                            <x-text-input id="lease-refund-reference" name="refund_reference" type="text" class="mt-1 block w-full" :value="old('refund_reference')" placeholder="{{ __('Transaction code or note') }}" />
                            <x-input-error class="mt-2" :messages="$errors->get('refund_reference')" />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-primary-button>{{ __('End lease') }}</x-primary-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'lease-end')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>
    @elseif ((float) $lease->deposit_amount > 0 && $lease->depositHeld() > 0 && ! $lease->hasRefundBeenPaid())
        <x-form-modal
            name="lease-refund"
            :title="__('Record deposit refund')"
            :subtitle="__('Refund :amount to :tenant.', ['amount' => \App\Support\Money::format($lease->refundDue(), $account->currency, 2), 'tenant' => $lease->tenant?->name])"
            :show="old('_modal') === 'lease-refund'"
        >
            <form method="POST" action="{{ route('leases.refund', $lease) }}" class="space-y-6">
                @csrf
                @method('PATCH')

                <input type="hidden" name="_modal" value="lease-refund">

                <div class="grid gap-6 sm:grid-cols-2">
                    <div>
                        <x-input-label for="refund-date" :value="__('Refund date')" required />
                        <x-text-input id="refund-date" name="refunded_on" type="date" class="mt-1 block w-full" :value="old('refunded_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" required />
                        <x-input-error class="mt-2" :messages="$errors->get('refunded_on')" />
                    </div>

                    <div>
                        <x-input-label for="refund-method" :value="__('Refund method')" required />
                        <x-select-input id="refund-method" name="refund_method" class="mt-1 block w-full">
                            <option value="">{{ __('Select a method') }}</option>
                            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                <option value="{{ $method->value }}" @selected(old('refund_method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error class="mt-2" :messages="$errors->get('refund_method')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="refund-reference" :value="__('Reference')" />
                    <x-text-input id="refund-reference" name="refund_reference" type="text" class="mt-1 block w-full" :value="old('refund_reference')" placeholder="{{ __('Transaction code or note') }}" />
                    <x-input-error class="mt-2" :messages="$errors->get('refund_reference')" />
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                    <x-primary-button>{{ __('Record refund') }}</x-primary-button>

                    <button type="button" x-on:click="$dispatch('close-modal', 'lease-refund')" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </x-form-modal>
        @endif
    @endunless
</x-app-layout>
