<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="$account->name"
                :subtitle="__(':type account · :currency · joined :date', ['type' => $account->type->label(), 'currency' => $account->currency, 'date' => $account->created_at?->format('j M Y')])"
            >
                <a href="{{ route('admin.accounts.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('All accounts') }}
                </a>

                @if ($account->status === \App\Enums\AccountStatus::Pending)
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'account-approve')"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950"
                    >
                        {{ __('Approve account') }}
                    </button>
                @elseif ($account->status === \App\Enums\AccountStatus::Suspended)
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'account-reactivate')"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950"
                    >
                        {{ __('Reactivate account') }}
                    </button>
                @else
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'account-suspend')"
                        class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950"
                    >
                        {{ __('Suspend account') }}
                    </button>
                @endif
            </x-page-header>

            <div class="flex flex-wrap items-center gap-3">
                <x-account-status-badge :status="$account->status" />

                @if ($account->approved_at)
                    <span class="text-xs text-slate-500 dark:text-gray-400">
                        {{ __('Approved :date', ['date' => $account->approved_at->format('j M Y')]) }}
                    </span>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card :label="__('Properties')" :value="$propertiesCount" tone="indigo" />
                <x-stat-card :label="__('Units')" :value="$unitsCount" tone="sky" />
                <x-stat-card :label="__('Active tenants')" :value="$activeTenantsCount" tone="green" />
                <x-stat-card :label="__('Users')" :value="$usersCount" tone="violet" />
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('People') }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Users who can sign in to this account.') }}</p>
                    </div>

                    <div class="p-6">
                        @if ($users->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No users belong to this account.') }}</p>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($users as $user)
                                <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-gray-400">{{ $user->email }}</p>
                                    </div>

                                    <span class="inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300">
                                        {{ $user->role->label() }}
                                    </span>
                                </li>
                                @endforeach
                            </ul>
                        @endif

                        @if ($users->hasPages())
                            <div class="mt-4 border-t border-slate-100 pt-4 dark:border-gray-800">{{ $users->links() }}</div>
                        @endif
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent properties') }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Latest buildings in this portfolio.') }}</p>
                    </div>

                    <div class="p-6">
                        @if ($properties->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No properties yet.') }}</p>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($properties as $property)
                                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $property->name }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-gray-400">
                                                {{ collect([$property->address_line, $property->city])->filter()->implode(', ') ?: __('No address') }}
                                            </p>
                                        </div>

                                        <span class="shrink-0 text-xs text-slate-500 dark:text-gray-400">
                                            {{ trans_choice(':count unit|:count units', $property->units_count) }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>

            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent tenants') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Latest renters recorded by this account.') }}</p>
                </div>

                <div class="p-6">
                    @if ($tenants->isEmpty())
                        <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No tenants yet.') }}</p>
                    @else
                        <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                            @foreach ($tenants as $tenant)
                                <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $tenant->name }}</p>
                                        <p class="truncate text-xs text-slate-500 dark:text-gray-400">
                                            {{ $tenant->unit ? $tenant->unit->name.' · '.($tenant->unit->property?->name ?? '') : __('Unassigned') }}
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-3">
                                        <x-money :amount="$tenant->latestLease?->monthly_rent ?? $tenant->unit?->monthly_rent ?? 0" :currency="$account->currency" :precision="0" class="text-sm text-gray-900 dark:text-gray-100" />
                                        <x-tenant-status-badge :status="$tenant->status" />
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
            <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Audit log') }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Meaningful changes recorded for this account.') }}</p>
                </div>

                <div class="p-6">
                    @if ($activities->isEmpty())
                        <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No activity recorded yet.') }}</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                                <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-4 dark:text-gray-400">{{ __('When') }}</th>
                                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-4 dark:text-gray-400">{{ __('Who') }}</th>
                                        <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-4 md:table-cell dark:text-gray-400">{{ __('Action') }}</th>
                                        <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-4 dark:text-gray-400">{{ __('Details') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                    @foreach ($activities as $activity)
                                        <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-4 dark:text-gray-300">
                                                {{ $activity->created_at?->format('j M Y, H:i') }}
                                            </td>
                                            <td class="px-3 py-4 sm:px-4">
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $activity->actorName() }}</div>
                                                @if ($activity->actorRole())
                                                    <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $activity->actorRole() }}</div>
                                                @endif
                                            </td>
                                            <td class="hidden whitespace-nowrap px-3 py-4 sm:px-4 md:table-cell">
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                    {{ $activity->actionLabel() }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-4 text-sm text-slate-700 sm:px-4 dark:text-gray-300">
                                                <span class="md:hidden">{{ $activity->actionLabel() }}: </span>{{ $activity->description }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($activities->hasPages())
                            <div class="mt-4 border-t border-slate-100 pt-4 dark:border-gray-800">
                                {{ $activities->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </section>
        </div>
    </div>

    @if ($account->status === \App\Enums\AccountStatus::Pending)
        <x-confirm-dialog
            name="account-approve"
            tone="primary"
            :title="__('Approve :account?', ['account' => $account->name])"
            :description="__('The owner will be able to sign in and manage their portfolio.')"
            :action="route('admin.accounts.approve', $account)"
            method="PATCH"
            :confirm-label="__('Approve account')"
        />
    @elseif ($account->status === \App\Enums\AccountStatus::Suspended)
        <x-confirm-dialog
            name="account-reactivate"
            tone="primary"
            :title="__('Reactivate :account?', ['account' => $account->name])"
            :description="__('The owner will be able to sign in again.')"
            :action="route('admin.accounts.reactivate', $account)"
            method="PATCH"
            :confirm-label="__('Reactivate account')"
        />
    @else
        <x-confirm-dialog
            name="account-suspend"
            :title="__('Suspend :account?', ['account' => $account->name])"
            :description="__('Owners in this account will be signed out and blocked until it is reactivated.')"
            :action="route('admin.accounts.suspend', $account)"
            method="PATCH"
            :confirm-label="__('Suspend account')"
        />
    @endif
</x-app-layout>
