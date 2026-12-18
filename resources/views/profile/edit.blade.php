<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <x-page-header
                :title="__('Profile')"
                :subtitle="__('Manage your personal details, password and account.')"
            />

            @if (session()->has('impersonator_id'))
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-medium text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                    {{ __('Impersonation is read-only. Profile details and password cannot be changed until you return to your admin account.') }}
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                            {{ __('Profile Information') }}
                        </h2>

                        <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Name') }}</dt>
                                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Email') }}</dt>
                                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $user->email }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ __('Phone number') }}</dt>
                                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $user->phone }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            @else
                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
