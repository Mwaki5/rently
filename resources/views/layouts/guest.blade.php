<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Rently') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />

        <!-- Theme -->
        <x-theme-script />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        @if (request()->routeIs('login'))
            <div class="min-h-screen bg-white dark:bg-gray-950">
                <div class="grid min-h-screen lg:grid-cols-[1.05fr_.95fr]">
                    <aside class="relative hidden overflow-hidden bg-[#0b1220] px-12 py-10 text-white lg:flex lg:flex-col xl:px-16">
                        <div class="pointer-events-none absolute -right-32 -top-28 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl" aria-hidden="true"></div>
                        <div class="pointer-events-none absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-sky-500/10 blur-3xl" aria-hidden="true"></div>

                        <a href="{{ route('home') }}" class="relative inline-flex w-fit items-center gap-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-500 text-white shadow-lg shadow-indigo-950/50">
                                <x-application-logo class="h-7 w-7" />
                            </span>
                            <span class="text-2xl font-semibold tracking-tight">{{ config('app.name', 'Rently') }}</span>
                        </a>

                        <div class="relative my-auto max-w-xl py-16">
                            <span class="inline-flex items-center rounded-full border border-indigo-300/20 bg-indigo-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-indigo-200">
                                {{ __('Rental management') }}
                            </span>
                            <h1 class="mt-6 text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">
                                {{ __('Your rental portfolio, all in one place.') }}
                            </h1>
                            <p class="mt-5 max-w-lg text-base leading-7 text-slate-300">
                                {{ __('Keep properties, tenants, leases and payments organized from one clear workspace.') }}
                            </p>

                            <ul class="mt-10 space-y-4 text-sm text-slate-200">
                                <li class="flex items-center gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                    </span>
                                    {{ __('See vacancies and occupied units at a glance') }}
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                    </span>
                                    {{ __('Keep lease invoices and receipts together') }}
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-400/10 text-emerald-300">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                    </span>
                                    {{ __('Follow each tenancy from move-in to move-out') }}
                                </li>
                            </ul>
                        </div>

                        <p class="relative text-xs text-slate-500">{{ __('A calmer way to manage rentals.') }}</p>
                    </aside>

                    <main class="flex min-h-screen flex-col justify-center px-5 py-10 sm:px-10 lg:px-14 xl:px-20">
                        <a href="{{ route('home') }}" class="mx-auto mb-10 inline-flex items-center gap-3 lg:hidden">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                                <x-application-logo class="h-6 w-6" />
                            </span>
                            <span class="text-xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ config('app.name', 'Rently') }}</span>
                        </a>

                        <div class="mx-auto w-full max-w-md">
                            <div class="mb-8">
                                <p class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">{{ __('Welcome back') }}</p>
                                <h2 class="mt-2 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ __('Sign in to your account') }}</h2>
                                <p class="mt-3 text-sm leading-6 text-slate-500 dark:text-gray-400">{{ __('Enter your email or phone number and password to continue.') }}</p>
                            </div>

                            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-slate-200/50 sm:p-8 dark:border-gray-800 dark:bg-gray-900 dark:shadow-black/20">
                                {{ $slot }}
                            </div>

                            <p class="mt-6 text-center text-xs text-slate-500 dark:text-gray-500">
                                {{ __('Your account information is protected with secure sign-in.') }}
                            </p>
                        </div>
                    </main>
                </div>
            </div>
        @else
            <div class="flex min-h-screen flex-col items-center bg-[#f4f7fb] px-4 py-8 sm:justify-center dark:bg-gray-950">
                <a href="{{ route('home') }}" class="mb-6 flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                        <x-application-logo class="h-6 w-6" />
                    </span>
                    <span class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ config('app.name', 'Rently') }}</span>
                </a>

                <div class="w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-6 shadow-xl shadow-slate-200/50 sm:max-w-lg lg:px-8 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </body>
</html>
