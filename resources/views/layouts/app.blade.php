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
    <body class="font-sans antialiased">
        @php
            $navUser = auth()->user();
            $navUser?->loadMissing('account');
            $navAccount = $navUser?->account;
            $initials = collect(preg_split('/\s+/', trim((string) ($navUser?->name ?? ''))) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div id="app-shell" x-data="{ sidebarOpen: false, dark: document.documentElement.classList.contains('dark') }" class="min-h-screen bg-[#f4f7fb] dark:bg-gray-950">
            <!-- Mobile sidebar backdrop -->
            <div
                x-show="sidebarOpen"
                x-cloak
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-gray-950/60 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>

            @include('layouts.navigation')

            <div class="lg:pl-64">
                <!-- Top bar -->
                <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8 dark:border-gray-800 dark:bg-gray-900/95">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="-ms-1 inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 lg:hidden dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                        aria-label="{{ __('Open navigation') }}"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    @if ($navUser)
                        <div class="ms-auto flex items-center gap-2 sm:gap-2.5">
                            <button
                                type="button"
                                x-on:click="dark = ! dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                                x-bind:title="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                                x-bind:aria-label="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                            >
                                <svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                                </svg>

                                <svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                                </svg>
                            </button>

                            <div
                                x-data="{ open: false }"
                                x-on:click.outside="open = false"
                                x-on:keydown.escape.window="open = false"
                                class="relative"
                            >
                                <button
                                    type="button"
                                    x-on:click="open = ! open"
                                    x-bind:aria-expanded="open.toString()"
                                    aria-haspopup="menu"
                                    class="flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1.5 pe-2 ps-1.5 text-left shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-gray-600 dark:hover:bg-gray-800 dark:focus:ring-offset-gray-950"
                                >
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                        {{ $initials !== '' ? $initials : 'U' }}
                                    </span>

                                    <span class="hidden max-w-[9rem] truncate text-sm font-semibold text-gray-900 sm:block dark:text-gray-100">
                                        {{ $navUser->name }}
                                    </span>

                                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    class="absolute end-0 z-50 mt-2 w-64 origin-top-right overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-xl shadow-slate-200/60 dark:border-gray-800 dark:bg-gray-900 dark:shadow-black/40"
                                    role="menu"
                                >
                                    <div class="border-b border-slate-100 px-4 py-3.5 dark:border-gray-800">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400 dark:text-gray-500">{{ __('Signed in as') }}</p>
                                        <p class="mt-1 truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $navUser->email }}</p>

                                        @if ($navUser->role)
                                            <span class="mt-2 inline-flex rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300">
                                                {{ $navUser->role->label() }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="p-2">
                                        <a
                                            href="{{ route('profile.edit') }}"
                                            role="menuitem"
                                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                                        >
                                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                            </svg>
                                            {{ __('Profile & password') }}
                                        </a>

                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf

                                            <button
                                                type="submit"
                                                role="menuitem"
                                                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                                </svg>
                                                {{ __('Log out') }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </header>

                @if (session()->has('impersonator_id'))
                    <div class="border-b border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/40">
                        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                            <p class="text-sm font-medium text-amber-900 dark:text-amber-200">
                                {{ __('Viewing as :name (:role). Impersonation is read-only — changes are disabled.', ['name' => $navUser?->name, 'role' => $navUser?->role?->label()]) }}
                            </p>

                            <form method="POST" action="{{ route('impersonation.destroy') }}">
                                @csrf
                                @method('DELETE')

                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-amber-500"
                                >
                                    {{ __('Return to admin') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <main class="min-h-[calc(100vh-4rem)]">
                    @if (session('success') || session('error'))
                        <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                            <x-flash-message />
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        <div
            id="page-loading-overlay"
            hidden
            role="status"
            aria-live="polite"
            aria-hidden="true"
            tabindex="-1"
            class="fixed inset-0 z-[100] items-center justify-center bg-slate-950/45 px-4 backdrop-blur-sm"
        >
            <div class="flex min-w-64 items-center gap-4 rounded-2xl border border-slate-200 bg-white px-6 py-5 shadow-2xl shadow-slate-950/20 dark:border-gray-700 dark:bg-gray-900">
                <svg class="h-6 w-6 shrink-0 animate-spin text-indigo-600 dark:text-indigo-400" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
                </svg>
                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ __('Loading page…') }}</span>
            </div>
        </div>
    </body>
</html>
