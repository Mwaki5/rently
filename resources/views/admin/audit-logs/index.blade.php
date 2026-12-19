<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Audit log')"
                :subtitle="__('Review meaningful changes across every account on the platform.')"
            >
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to overview') }}
                </a>
            </x-page-header>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-5">
                <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[12rem] flex-1">
                        <label for="admin-audit-search" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('Search') }}</label>
                        <x-text-input id="admin-audit-search" name="q" type="search" :value="$search" maxlength="100" class="mt-1 block w-full" placeholder="{{ __('Description, action or account') }}" />
                    </div>

                    <div>
                        <label for="admin-audit-account" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('Account') }}</label>
                        <x-select-input id="admin-audit-account" name="account_id" class="mt-1 block w-full text-sm">
                            <option value="">{{ __('All accounts') }}</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected((string) $accountId === (string) $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div>
                        <label for="admin-audit-action" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('Action') }}</label>
                        <x-select-input id="admin-audit-action" name="action" class="mt-1 block w-full text-sm">
                            <option value="">{{ __('All actions') }}</option>
                            @foreach ($actions as $actionOption)
                                <option value="{{ $actionOption->value }}" @selected($action === $actionOption->value)>{{ $actionOption->label() }}</option>
                            @endforeach
                        </x-select-input>
                    </div>

                    <div>
                        <label for="admin-audit-from" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('From') }}</label>
                        <x-text-input id="admin-audit-from" name="from" type="date" :value="$from" class="mt-1 block w-full py-1.5 text-sm" />
                    </div>

                    <div>
                        <label for="admin-audit-to" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('To') }}</label>
                        <x-text-input id="admin-audit-to" name="to" type="date" :value="$to" class="mt-1 block w-full py-1.5 text-sm" />
                    </div>

                    <x-secondary-button type="submit">{{ __('Apply filters') }}</x-secondary-button>

                    @if ($search !== '' || $action !== null || $accountId !== null || $from !== null || $to !== null)
                        <a href="{{ route('admin.audit-logs.index') }}" class="pb-2 text-sm font-medium text-slate-600 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">
                            {{ __('Clear filters') }}
                        </a>
                    @endif
                </form>
            </div>

            @if ($activities->isEmpty())
                <x-empty-state
                    :title="$search !== '' || $action !== null || $accountId !== null || $from !== null || $to !== null ? __('No activity matches these filters') : __('No activity yet')"
                    :description="$search !== '' || $action !== null || $accountId !== null || $from !== null || $to !== null ? __('Try a different search, action, account or date range.') : __('Changes made in any account will appear here.')"
                >
                    <x-slot name="icon">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </x-slot>

                    @if ($search !== '' || $action !== null || $accountId !== null || $from !== null || $to !== null)
                        <a href="{{ route('admin.audit-logs.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                            {{ __('Clear filters') }}
                        </a>
                    @endif
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('When') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Account') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Who') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Action') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Details') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($activities as $activity)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">
                                            {{ $activity->created_at?->format('j M Y, H:i') }}
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            @if ($activity->account)
                                                <a href="{{ route('admin.accounts.show', $activity->account) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                    {{ $activity->account->name }}
                                                </a>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('Platform') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $activity->actorName() }}</div>
                                            @if ($activity->actorRole())
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $activity->actorRole() }}</div>
                                            @endif
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 sm:px-6 md:table-cell">
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ $activity->actionLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-sm text-slate-700 sm:px-6 dark:text-gray-300">
                                            <span class="md:hidden">{{ $activity->actionLabel() }}: </span>{{ $activity->description }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $activities->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
