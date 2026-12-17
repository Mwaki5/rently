<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Platform overview')"
                :subtitle="__('Accounts, users and portfolios across Rently.')"
            >
                <a href="{{ route('admin.accounts.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('View accounts') }}
                </a>
            </x-page-header>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <x-stat-card
                    :label="__('Accounts')"
                    :value="$stats['accounts']"
                    :hint="__(':active active · :pending pending · :suspended suspended', ['active' => $stats['active_accounts'], 'pending' => $stats['pending_accounts'], 'suspended' => $stats['suspended_accounts']])"
                    tone="indigo"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </x-slot>
                </x-stat-card>

                <a href="{{ route('admin.approvals.index') }}" class="group block rounded-2xl transition hover:ring-2 hover:ring-amber-200 dark:hover:ring-amber-900">
                    <x-stat-card
                        :label="__('Pending approvals')"
                        :value="$stats['pending_accounts']"
                        :hint="__('Accounts waiting for review')"
                        tone="amber"
                    >
                        <x-slot name="icon">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </x-slot>
                    </x-stat-card>
                </a>

                <x-stat-card
                    :label="__('Users')"
                    :value="$stats['users']"
                    :hint="trans_choice(':count super admin|:count super admins', $stats['super_admins'])"
                    tone="sky"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.26-.584-7.499-1.632z" />
                        </svg>
                    </x-slot>
                </x-stat-card>

                <x-stat-card
                    :label="__('Properties')"
                    :value="$stats['properties']"
                    :hint="__('Across every account')"
                    tone="violet"
                />

                <x-stat-card
                    :label="__('Units')"
                    :value="$stats['units']"
                    :hint="__('Leasable spaces on the platform')"
                    tone="green"
                />

                <x-stat-card
                    :label="__('Active tenants')"
                    :value="$stats['active_tenants']"
                    :hint="__('Current tenancies')"
                    tone="rose"
                />
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent accounts') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Newest accounts on the platform.') }}</p>
                        </div>

                        <a href="{{ route('admin.accounts.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('View all') }}
                        </a>
                    </div>

                    <div class="p-6">
                        @if ($recentAccounts->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No accounts yet.') }}</p>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($recentAccounts as $account)
                                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.accounts.show', $account) }}" class="truncate text-sm font-medium text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $account->name }}
                                            </a>
                                            <p class="text-xs text-slate-500 dark:text-gray-400">{{ $account->type->label() }} · {{ $account->created_at?->format('j M Y') }}</p>
                                        </div>

                                        <x-account-status-badge :status="$account->status" />
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Recent users') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('The latest people to join.') }}</p>
                        </div>

                        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('View all') }}
                        </a>
                    </div>

                    <div class="p-6">
                        @if ($recentUsers->isEmpty())
                            <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('No users yet.') }}</p>
                        @else
                            <ul class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($recentUsers as $user)
                                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-slate-500 dark:text-gray-400">
                                                {{ $user->role->label() }} · {{ $user->account?->name ?? __('Platform') }}
                                            </p>
                                        </div>

                                        <span class="shrink-0 text-xs text-slate-500 dark:text-gray-400">{{ $user->created_at?->format('j M Y') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
