<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Users')"
                :subtitle="__('Everyone with a login on the platform.')"
            >
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to overview') }}
                </a>
            </x-page-header>

            <x-list-search
                :action="route('admin.users.index')"
                :value="$search"
                input-id="admin-user-search"
                :placeholder="__('Name, email, phone or account')"
            />

            @if ($users->isEmpty())
                <x-empty-state
                    :title="$search !== '' ? __('No users match your search') : __('No users yet')"
                    :description="$search !== '' ? __('Try another name, email, phone or account.') : __('Users created through signup will appear here.')"
                />
            @else
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-800">
                            <thead class="bg-slate-50/80 dark:bg-gray-800/50">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('User') }}</th>
                                    <th scope="col" class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">{{ __('Role') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 md:table-cell dark:text-gray-400">{{ __('Account') }}</th>
                                    <th scope="col" class="hidden px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 xl:table-cell dark:text-gray-400">{{ __('Joined') }}</th>
                                    <th scope="col" class="px-3 py-3 text-right text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 sm:px-6 dark:text-gray-400">
                                        <span class="sr-only">{{ __('Actions') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-gray-800">
                                @foreach ($users as $user)
                                    @php
                                        $roleClasses = match ($user->role) {
                                            \App\Enums\UserRole::Owner => 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300',
                                            \App\Enums\UserRole::Tenant => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
                                            \App\Enums\UserRole::SuperAdmin => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300',
                                        };
                                    @endphp

                                    <tr class="transition hover:bg-slate-50/70 dark:hover:bg-gray-800/40">
                                        <td class="px-3 py-4 sm:px-6">
                                            <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $user->name }}</div>
                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-gray-400">{{ $user->email }}</div>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-4 sm:px-6">
                                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em] {{ $roleClasses }}">
                                                {{ $user->role->label() }}
                                            </span>
                                        </td>

                                        <td class="hidden px-3 py-4 sm:px-6 md:table-cell">
                                            @if ($user->account)
                                                <a href="{{ route('admin.accounts.show', $user->account) }}" class="text-sm text-slate-700 hover:text-indigo-600 dark:text-gray-300 dark:hover:text-indigo-400">
                                                    {{ $user->account->name }}
                                                </a>
                                                <div class="text-xs text-slate-500 dark:text-gray-400">{{ $user->account->status->label() }}</div>
                                            @else
                                                <span class="text-sm text-slate-400 dark:text-gray-500">{{ __('Platform') }}</span>
                                            @endif
                                        </td>

                                        <td class="hidden whitespace-nowrap px-3 py-4 text-sm text-slate-600 sm:px-6 xl:table-cell dark:text-gray-300">
                                            {{ $user->created_at?->format('j M Y') }}
                                        </td>

                                        <td class="px-4 py-4 text-right sm:px-6">
                                            @if (! $user->isSuperAdmin() && $user->account?->isActive())
                                                <button
                                                    type="button"
                                                    x-on:click="$dispatch('open-modal', 'impersonate-{{ $user->id }}')"
                                                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                                                >
                                                    {{ __('Impersonate') }}
                                                </button>
                                            @else
                                                <span class="text-xs text-slate-400 dark:text-gray-500">{{ __('Not available') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

    @foreach ($users as $user)
        @if (! $user->isSuperAdmin() && $user->account?->isActive())
            <x-confirm-dialog
                :name="'impersonate-'.$user->id"
                tone="primary"
                :title="__('Impersonate :user?', ['user' => $user->name])"
                :description="__('You will browse the application as this user. Use the banner at the top to return to admin.')"
                :action="route('admin.users.impersonate', $user)"
                method="POST"
                :confirm-label="__('Impersonate user')"
            />
        @endif
    @endforeach
</x-app-layout>
