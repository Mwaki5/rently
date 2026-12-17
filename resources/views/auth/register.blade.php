<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" x-data="{ accountType: @js(old('account_type', 'individual')) }">
        @csrf

        <div>
            <x-input-label :value="__('Account type')" />

            <div class="mt-2 grid grid-cols-2 gap-3">
                <label
                    class="flex cursor-pointer items-center gap-3 rounded-lg border p-4 transition"
                    :class="accountType === 'individual' ? 'border-indigo-500 ring-2 ring-indigo-500' : 'border-gray-300 dark:border-gray-600'"
                >
                    <input
                        type="radio"
                        name="account_type"
                        value="individual"
                        x-model="accountType"
                        @checked(old('account_type', 'individual') === 'individual')
                        class="text-indigo-600 focus:ring-indigo-500 dark:bg-gray-900 dark:border-gray-700"
                    >
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Individual') }}</span>
                </label>

                <label
                    class="flex cursor-pointer items-center gap-3 rounded-lg border p-4 transition"
                    :class="accountType === 'organisation' ? 'border-indigo-500 ring-2 ring-indigo-500' : 'border-gray-300 dark:border-gray-600'"
                >
                    <input
                        type="radio"
                        name="account_type"
                        value="organisation"
                        x-model="accountType"
                        @checked(old('account_type') === 'organisation')
                        class="text-indigo-600 focus:ring-indigo-500 dark:bg-gray-900 dark:border-gray-700"
                    >
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Organisation') }}</span>
                </label>
            </div>

            <x-input-error :messages="$errors->get('account_type')" class="mt-2" />
        </div>

        <div class="mt-4">
            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300" x-text="accountType === 'organisation' ? @js(__('Organisation name')) : @js(__('Full name'))"></label>
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="accountType === 'organisation'" x-cloak>
                {{ __('This name will appear on the account and can be changed later.') }}
            </p>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" :value="__('Phone number')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="+254 712 345 678" />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('You can use this number to sign in.') }}</p>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('At least 10 characters, including letters and numbers.') }}</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Create account') }}
            </x-primary-button>
        </div>

        <p class="mt-4 text-center text-xs text-gray-500 dark:text-gray-400">
            {{ __('New accounts are reviewed by a platform administrator before you can sign in.') }}
        </p>
    </form>
</x-guest-layout>
