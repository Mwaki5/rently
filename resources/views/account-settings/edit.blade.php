<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl space-y-6">
            <x-page-header
                :title="__('Account settings')"
                :subtitle="__('Branding and contact details shown on invoices, receipts, reports and lease agreements.')"
            >
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to dashboard') }}
                </a>
            </x-page-header>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                <form method="POST" action="{{ route('account.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-input-label for="account-name" :value="__('Account name')" required />
                            <x-text-input id="account-name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $account->name)" required autocomplete="organization" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <div>
                            <x-input-label for="account-email" :value="__('Contact email')" />
                            <x-text-input id="account-email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $account->email)" autocomplete="email" />
                            <x-input-error class="mt-2" :messages="$errors->get('email')" />
                        </div>

                        <div>
                            <x-input-label for="account-phone" :value="__('Contact phone')" />
                            <x-text-input id="account-phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $account->phone)" autocomplete="tel" placeholder="{{ __('e.g. 0712345678') }}" />
                            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="account-address" :value="__('Business address')" />
                            <x-textarea-input id="account-address" name="address" class="mt-1 block w-full" rows="3">{{ old('address', $account->address) }}</x-textarea-input>
                            <x-input-error class="mt-2" :messages="$errors->get('address')" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="account-registration-number" :value="__('Registration number')" />
                            <x-text-input id="account-registration-number" name="registration_number" type="text" class="mt-1 block w-full" :value="old('registration_number', $account->registration_number)" placeholder="{{ __('Company or business registration number') }}" />
                            <x-input-error class="mt-2" :messages="$errors->get('registration_number')" />
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-6 dark:border-gray-800">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ __('Logo') }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ __('Shown at the top of PDF documents. JPG, PNG or WebP up to 2 MB.') }}</p>

                        @if ($account->logo_path)
                            <div class="mt-4 flex flex-wrap items-end gap-4">
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($account->logo_path) }}"
                                        alt="{{ __('Current logo') }}"
                                        class="h-16 w-auto max-w-[180px] object-contain"
                                    >
                                </div>

                                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900" @checked(old('remove_logo'))>
                                    {{ __('Remove current logo') }}
                                </label>
                            </div>
                        @endif

                        <div class="mt-4">
                            <x-input-label for="account-logo" :value="$account->logo_path ? __('Replace logo') : __('Upload logo')" />
                            <input
                                id="account-logo"
                                name="logo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1 block w-full rounded-md border border-gray-300 text-sm text-slate-600 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:file:bg-gray-800 dark:file:text-gray-200"
                            >
                            <x-input-error class="mt-2" :messages="$errors->get('logo')" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6 dark:border-gray-800">
                        <x-primary-button>{{ __('Save settings') }}</x-primary-button>

                        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">
                            {{ __('Cancel') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
