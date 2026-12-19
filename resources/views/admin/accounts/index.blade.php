<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Accounts')"
                :subtitle="__('Every owner and organisation on the platform.')"
            >
                <a href="{{ route('admin.approvals.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Pending approvals') }}
                </a>

                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to overview') }}
                </a>
            </x-page-header>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($statuses as $statusOption)
                        <a
                            href="{{ route('admin.accounts.index', array_filter(['status' => $statusOption->value, 'type' => $type, 'q' => $search], fn ($value): bool => $value !== null && $value !== '')) }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                                'bg-slate-900 text-white dark:bg-gray-100 dark:text-gray-900' => $status === $statusOption->value,
                                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' => $status !== $statusOption->value,
                            ])
                        >
                            {{ $statusOption->label() }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($types as $typeOption)
                        <a
                            href="{{ route('admin.accounts.index', array_filter(['type' => $typeOption->value, 'status' => $status, 'q' => $search], fn ($value): bool => $value !== null && $value !== '')) }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                                'bg-indigo-600 text-white' => $type === $typeOption->value,
                                'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' => $type !== $typeOption->value,
                            ])
                        >
                            {{ $typeOption->label() }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-list-search
                    :action="route('admin.accounts.index')"
                    :value="$search"
                    :filters="['status' => $status, 'type' => $type]"
                    input-id="admin-account-search"
                    :placeholder="__('Account, owner, email or phone')"
                />

                @if ($status !== null || $type !== null || $search !== '')
                    <a href="{{ route('admin.accounts.index') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">
                        {{ __('Clear filters') }}
                    </a>
                @endif
            </div>

            @if ($accounts->isEmpty())
                <x-empty-state
                    :title="$search !== '' || $status !== null || $type !== null ? __('No accounts match these filters') : __('No accounts yet')"
                    :description="$search !== '' || $status !== null || $type !== null ? __('Try a different search, status or account type.') : __('Accounts created through signup will appear here.')"
                >
                    @if ($search !== '' || $status !== null || $type !== null)
                        <a href="{{ route('admin.accounts.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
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
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Account') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Owner') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Users') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Status') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('Created') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($accounts as $account)
                                    @php($owner = $account->users->first(fn ($user) => $user->isOwner()))

                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <a href="{{ route('admin.accounts.show', $account) }}" class="block max-w-[16rem] truncate text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $account->name }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $account->type->label() }} · {{ $account->currency }}</div>
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            @if ($owner)
                                                <div class="text-sm text-slate-700 dark:text-gray-300">{{ $owner->name }}</div>
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $owner->email }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">—</span>
                                            @endif
                                        </td>

                                        <td class="hidden px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            {{ trans_choice(':count user|:count users', $account->users_count) }}
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <x-account-status-badge :status="$account->status" />
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 xl:table-cell dark:text-gray-300">
                                            {{ $account->created_at?->format('j M Y') }}
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            <a
                                                href="{{ route('admin.accounts.show', $account) }}"
                                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                                            >
                                                {{ __('Manage') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $accounts->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
