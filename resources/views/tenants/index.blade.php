<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Tenants')"
                :subtitle="__('Renters and their current units in :account.', ['account' => $account->name])"
            >
                <a
                    href="{{ route('tenants.report', array_filter(['q' => $search], fn ($value): bool => $value !== '')) }}"
                    data-no-page-loading
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    {{ __('Download PDF') }}
                </a>

                @unless (session()->has('impersonator_id'))
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'tenant-create')"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:shadow-none dark:focus:ring-offset-gray-950"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        {{ __('Add tenant') }}
                    </button>
                @endunless
            </x-page-header>

            <x-list-search
                :action="route('tenants.index')"
                :value="$search"
                input-id="tenant-search"
                :placeholder="__('Tenant name, phone or email')"
            />

            @if ($tenants->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? __('No tenants match your search') : __('No tenants yet')"
                    :description="$search !== '' ? __('Try another tenant name, phone or email.') : __('Add a renter and assign them to a vacant unit.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.26-.584-7.499-1.632z" />
                        </svg>
                    </x-slot>

                    @unless (session()->has('impersonator_id'))
                        <button
                            type="button"
                            x-on:click="$dispatch('open-modal', 'tenant-create')"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500"
                        >
                            {{ __('Add tenant') }}
                        </button>
                    @endunless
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
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Move-in') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($tenants as $tenant)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <a href="{{ route('tenants.show', $tenant) }}" class="text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">{{ $tenant->name }}</a>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">
                                                {{ collect([$tenant->phone, $tenant->email])->filter()->implode(' · ') }}
                                            </div>
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            @if ($tenant->unit)
                                                <div class="text-sm text-slate-700 dark:text-gray-300">{{ $tenant->unit->name }}</div>
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $tenant->unit->property?->name ?? '—' }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('Unassigned') }}</span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 sm:px-6 dark:text-gray-100">
                                            <x-money :amount="$tenant->latestLease?->monthly_rent ?? $tenant->unit?->monthly_rent ?? 0" :currency="$account->currency" :precision="0" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            {{ $tenant->move_in_date?->format('j M Y') ?? '—' }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-tenant-status-badge :status="$tenant->status" />
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <div class="flex items-center justify-end gap-1">
                                                @if ($tenant->activeLease)
                                                    <a
                                                        href="{{ route('leases.show', $tenant->activeLease) }}"
                                                        title="{{ __('Open lease') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-indigo-950/40 dark:hover:text-indigo-400"
                                                    >
                                                        <span class="sr-only">{{ __('Open lease for :tenant', ['tenant' => $tenant->name]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                        </svg>
                                                    </a>
                                                @endif

                                                @unless (session()->has('impersonator_id'))
                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'tenant-edit-{{ $tenant->id }}')"
                                                        title="{{ __('Edit') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                                                    >
                                                        <span class="sr-only">{{ __('Edit :tenant', ['tenant' => $tenant->name]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5v5.625a2.25 2.25 0 01-2.25 2.25H5.25a2.25 2.25 0 01-2.25-2.25V6.75A2.25 2.25 0 015.25 4.5h5.625" />
                                                        </svg>
                                                    </button>

                                                    @if ($tenant->isActive())
                                                        <button
                                                            type="button"
                                                            x-on:click="$dispatch('open-modal', 'tenant-end-{{ $tenant->id }}')"
                                                            title="{{ __('End tenancy') }}"
                                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-amber-50 hover:text-amber-600 dark:text-gray-400 dark:hover:bg-amber-950/40 dark:hover:text-amber-400"
                                                        >
                                                            <span class="sr-only">{{ __('End tenancy for :tenant', ['tenant' => $tenant->name]) }}</span>
                                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                                            </svg>
                                                        </button>
                                                    @endif

                                                    <button
                                                        type="button"
                                                        x-on:click="$dispatch('open-modal', 'tenant-delete-{{ $tenant->id }}')"
                                                        title="{{ __('Delete') }}"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 dark:text-gray-400 dark:hover:bg-rose-950/40 dark:hover:text-rose-400"
                                                    >
                                                        <span class="sr-only">{{ __('Delete :tenant', ['tenant' => $tenant->name]) }}</span>
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                @endunless
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $tenants->links() }}
                </div>
            @endif
        </div>
    </div>

    @unless (session()->has('impersonator_id'))
        <x-form-modal
            name="tenant-create"
            :title="__('Add tenant')"
            :subtitle="__('Add a renter for :account. Assigning a vacant unit starts a lease and creates its deposit and first-month rent invoices.', ['account' => $account->name])"
            :show="old('_modal') === 'tenant-create'"
        >
            @include('tenants.partials.form', [
                'action' => route('tenants.store'),
                'method' => 'POST',
                'submitLabel' => __('Add tenant'),
                'tenant' => null,
                'modal' => 'tenant-create',
                'prefix' => 'tenant-create',
            ])
        </x-form-modal>

        @foreach ($tenants as $tenant)
            <x-form-modal
                :name="'tenant-edit-'.$tenant->id"
                :title="__('Edit tenant')"
                :subtitle="$tenant->name"
                :show="old('_modal') === 'tenant-edit-'.$tenant->id"
            >
                @include('tenants.partials.form', [
                    'action' => route('tenants.update', $tenant),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'units' => $unitChoices->get($tenant->id, $units),
                    'modal' => 'tenant-edit-'.$tenant->id,
                    'prefix' => 'tenant-edit-'.$tenant->id,
                ])
            </x-form-modal>

            @if ($tenant->isActive())
                <x-form-modal
                    :name="'tenant-end-'.$tenant->id"
                    :title="__('End tenancy for :tenant?', ['tenant' => $tenant->name])"
                    :subtitle="__('The unit will be marked vacant again.')"
                    :show="old('_modal') === 'tenant-end-'.$tenant->id"
                >
                    <form
                        method="POST"
                        action="{{ route('tenants.end', $tenant) }}"
                        class="space-y-6"
                        x-data="{
                            held: {{ (float) ($tenant->activeLease?->depositInvoice?->amount_paid ?? 0) }},
                            damages: {{ (float) old('damage_amount', 0) }},
                            refundNow: {{ old('refund_now') ? 'true' : 'false' }},
                            get refund() {
                                return Math.max(0, Math.round((this.held - this.damages) * 100) / 100);
                            },
                        }"
                    >
                        @csrf
                        @method('PATCH')

                        <input type="hidden" name="_modal" value="{{ 'tenant-end-'.$tenant->id }}">

                        <div class="grid gap-6 sm:grid-cols-2">
                            <div>
                                <x-input-label :for="'tenant-end-date-'.$tenant->id" :value="__('Move-out date')" required />
                                <x-text-input :id="'tenant-end-date-'.$tenant->id" name="move_out_date" type="date" class="mt-1 block w-full" :value="old('move_out_date', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" required />
                                <x-input-error class="mt-2" :messages="$errors->get('move_out_date')" />
                            </div>

                            <div>
                                <x-input-label :for="'tenant-damages-'.$tenant->id" :value="__('Damages (:currency)', ['currency' => $account->currency])" />
                                <x-text-input :id="'tenant-damages-'.$tenant->id" name="damage_amount" type="number" min="0" step="0.01" class="mt-1 block w-full" x-model.number="damages" x-on:input="if (damages < 0) damages = 0" />
                                <x-input-error class="mt-2" :messages="$errors->get('damage_amount')" />
                            </div>
                        </div>

                        <div>
                            <x-input-label :for="'tenant-damage-notes-'.$tenant->id" :value="__('Damage notes')" />
                            <x-textarea-input :id="'tenant-damage-notes-'.$tenant->id" name="damage_notes" class="mt-1 block w-full" rows="2">{{ old('damage_notes') }}</x-textarea-input>
                            <x-input-error class="mt-2" :messages="$errors->get('damage_notes')" />
                        </div>

                        @if ($tenant->activeLease?->depositInvoice)
                            <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm dark:bg-gray-800/60">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-slate-600 dark:text-gray-400">{{ __('Deposit collected') }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="held.toLocaleString('en-KE', { minimumFractionDigits: 2 })"></span>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <span class="text-slate-600 dark:text-gray-400">{{ __('Refund due') }}</span>
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400" x-text="refund.toLocaleString('en-KE', { minimumFractionDigits: 2 })"></span>
                                </div>
                            </div>

                            <div class="rounded-lg border border-slate-200 p-4 dark:border-gray-700">
                                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="refund_now" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900" x-model="refundNow" @checked(old('refund_now'))>
                                    {{ __('Refund the deposit now') }}
                                </label>

                                <div class="mt-4 grid gap-4 sm:grid-cols-2" x-show="refundNow" x-cloak>
                                    <div>
                                        <x-input-label :for="'tenant-refunded-on-'.$tenant->id" :value="__('Refund date')" />
                                        <x-text-input :id="'tenant-refunded-on-'.$tenant->id" name="refunded_on" type="date" class="mt-1 block w-full" :value="old('refunded_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" />
                                        <x-input-error class="mt-2" :messages="$errors->get('refunded_on')" />
                                    </div>

                                    <div>
                                        <x-input-label :for="'tenant-refund-method-'.$tenant->id" :value="__('Refund method')" />
                                        <x-select-input :id="'tenant-refund-method-'.$tenant->id" name="refund_method" class="mt-1 block w-full">
                                            <option value="">{{ __('Select a method') }}</option>
                                            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                                                <option value="{{ $method->value }}" @selected(old('refund_method') === $method->value)>{{ $method->label() }}</option>
                                            @endforeach
                                        </x-select-input>
                                        <x-input-error class="mt-2" :messages="$errors->get('refund_method')" />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <x-input-label :for="'tenant-refund-reference-'.$tenant->id" :value="__('Reference')" />
                                        <x-text-input :id="'tenant-refund-reference-'.$tenant->id" name="refund_reference" type="text" class="mt-1 block w-full" :value="old('refund_reference')" placeholder="{{ __('Transaction code or note') }}" />
                                        <x-input-error class="mt-2" :messages="$errors->get('refund_reference')" />
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                            <x-primary-button>{{ __('End tenancy') }}</x-primary-button>

                            <button type="button" x-on:click="$dispatch('close-modal', @js('tenant-end-'.$tenant->id))" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </form>
                </x-form-modal>
            @endif

            <x-confirm-dialog
                :name="'tenant-delete-'.$tenant->id"
                :title="__('Delete :tenant?', ['tenant' => $tenant->name])"
                :description="__('The tenant record will be removed. Their unit is released if they are still active.')"
                :action="route('tenants.destroy', $tenant)"
                :confirm-label="__('Delete tenant')"
            />
        @endforeach
    @endunless
</x-app-layout>
