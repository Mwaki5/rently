<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Impersonation history')"
                :subtitle="__('Every session where a super admin viewed the platform as another user.')"
            >
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to overview') }}
                </a>
            </x-page-header>

            <x-list-search
                :action="route('admin.impersonations.index')"
                :value="$search"
                input-id="admin-impersonation-search"
                :placeholder="__('Admin, target user or account')"
            />

            @if ($impersonations->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? __('No impersonations match your search') : __('No impersonations yet')"
                    :description="$search !== '' ? __('Try another admin, target user or account name.') : __('Impersonation sessions started by super admins will appear here.')"
                />
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Started') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Admin') }}</th>
                                    <th scope="col" class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Target user') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Account') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Session') }}</th>
                                    <th scope="col" class="hidden px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('IP address') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($impersonations as $impersonation)
                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 dark:text-gray-300">
                                            {{ $impersonation->started_at?->format('j M Y, H:i') }}
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            @if ($impersonation->admin)
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $impersonation->admin->name }}</div>
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $impersonation->admin->email }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('Removed admin') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 sm:px-6">
                                            @if ($impersonation->targetUser)
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $impersonation->targetUser->name }}</div>
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $impersonation->targetUser->email }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('Removed user') }}</span>
                                            @endif
                                        </td>
                                        <td class="hidden px-4 py-4 text-sm sm:px-6 md:table-cell">
                                            @if ($impersonation->targetUser?->account)
                                                <a href="{{ route('admin.accounts.show', $impersonation->targetUser->account) }}" class="text-slate-700 hover:text-indigo-600 dark:text-gray-300 dark:hover:text-indigo-400">
                                                    {{ $impersonation->targetUser->account->name }}
                                                </a>
                                            @else
                                                <span class="text-slate-400 dark:text-gray-500">—</span>
                                            @endif
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 text-sm sm:px-6 lg:table-cell">
                                            @if ($impersonation->ended_at)
                                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                    {{ __('Ended :date', ['date' => $impersonation->ended_at->format('j M Y, H:i')]) }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    {{ __('Active') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-4 text-sm text-slate-600 sm:px-6 xl:table-cell dark:text-gray-300">
                                            {{ $impersonation->ip_address ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $impersonations->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
