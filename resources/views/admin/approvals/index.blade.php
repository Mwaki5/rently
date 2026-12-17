<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Pending approvals')"
                :subtitle="__('New owner registrations waiting for review before they can sign in.')"
            >
                <a href="{{ route('admin.accounts.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('All accounts') }}
                </a>

                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to overview') }}
                </a>
            </x-page-header>

            @if ($accounts->isEmpty())
                <x-empty-state
                    :title="__('No pending approvals')"
                    :description="__('New owner registrations will appear here for review before they can sign in.')"
                >
                    <a href="{{ route('admin.accounts.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                        {{ __('View all accounts') }}
                    </a>
                </x-empty-state>
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Account') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Owner') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 lg:table-cell dark:text-gray-400">{{ __('Signed up') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($accounts as $account)
                                    @php($owner = $account->users->first())

                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <a href="{{ route('admin.accounts.show', $account) }}" class="block max-w-[16rem] truncate text-sm font-semibold text-gray-900 hover:text-indigo-600 dark:text-gray-100 dark:hover:text-indigo-400">
                                                {{ $account->name }}
                                            </a>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $account->type->label() }} &middot; {{ $account->currency }}</div>
                                        </td>

                                        <td class="px-3 py-4 sm:px-6">
                                            @if ($owner)
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $owner->name }}</div>
                                                <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $owner->email }}</div>
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $owner->phone }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('No owner user') }}</span>
                                            @endif
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 lg:table-cell dark:text-gray-300">
                                            {{ $account->created_at?->format('j M Y') }}
                                        </td>

                                        <td class="px-3 py-4 text-right sm:px-6">
                                            <div class="flex flex-wrap justify-end gap-2">
                                                <button
                                                    type="button"
                                                    x-on:click="$dispatch('open-modal', 'approve-account-{{ $account->id }}')"
                                                    class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-950"
                                                >
                                                    {{ __('Approve') }}
                                                </button>

                                                <a
                                                    href="{{ route('admin.accounts.show', $account) }}"
                                                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                                                >
                                                    {{ __('Review') }}
                                                </a>
                                            </div>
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

    @foreach ($accounts as $account)
        <x-confirm-dialog
            :name="'approve-account-'.$account->id"
            tone="primary"
            :title="__('Approve :account?', ['account' => $account->name])"
            :description="__('The owner will be able to sign in and manage their portfolio.')"
            :action="route('admin.accounts.approve', $account)"
            method="PATCH"
            :confirm-label="__('Approve account')"
        />
    @endforeach
</x-app-layout>
