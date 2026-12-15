<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ __('Rently keeps properties, leases, deposits, invoices and payments in one calm, precise workspace.') }}">

        <title>{{ config('app.name', 'Rently') }} — {{ __('Rental management, without the noise') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />

        <!-- Theme -->
        <x-theme-script />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            @keyframes rently-rise {
                from { opacity: 0; transform: translateY(14px); }
                to { opacity: 1; transform: translateY(0); }
            }

            .rently-reveal {
                animation: rently-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
            }

            .rently-delay-1 { animation-delay: 0.08s; }
            .rently-delay-2 { animation-delay: 0.16s; }
            .rently-delay-3 { animation-delay: 0.24s; }

            @media (prefers-reduced-motion: reduce) {
                .rently-reveal { animation: none; }
            }
        </style>
    </head>
    <body class="font-sans antialiased">
        <div
            x-data="{ dark: document.documentElement.classList.contains('dark') }"
            class="relative min-h-screen overflow-hidden bg-[#f7f8fc] text-slate-900 dark:bg-gray-950 dark:text-gray-100"
        >
            {{-- Ambient light --}}
            <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[36rem] bg-[radial-gradient(60%_60%_at_50%_0%,rgba(99,102,241,0.10),transparent_70%)] dark:bg-[radial-gradient(60%_60%_at_50%_0%,rgba(99,102,241,0.16),transparent_70%)]"></div>

            <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-6 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-200/70 dark:shadow-none">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                    </span>
                    <span class="text-lg font-semibold tracking-tight">{{ config('app.name', 'Rently') }}</span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-slate-500 md:flex dark:text-gray-400">
                    <a href="#features" class="transition hover:text-slate-900 dark:hover:text-gray-100">{{ __('Features') }}</a>
                    <a href="#how" class="transition hover:text-slate-900 dark:hover:text-gray-100">{{ __('How it works') }}</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        x-on:click="dark = ! dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        x-bind:title="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                        x-bind:aria-label="dark ? '{{ __('Switch to light mode') }}' : '{{ __('Switch to dark mode') }}'"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white/70 text-slate-500 transition hover:text-slate-800 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-400 dark:hover:text-gray-100"
                    >
                        <svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                        </svg>
                        <svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                    </button>

                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-200/60 transition hover:bg-indigo-500 dark:shadow-none">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden text-sm font-medium text-slate-600 transition hover:text-slate-900 sm:inline dark:text-gray-300 dark:hover:text-white">
                            {{ __('Log in') }}
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 dark:bg-white dark:text-slate-900 dark:hover:bg-gray-200">
                                {{ __('Get started') }}
                            </a>
                        @endif
                    @endauth
                </div>
            </header>

            <main class="mx-auto max-w-6xl px-5 pb-24 sm:px-8">
                {{-- Hero --}}
                <section class="grid items-center gap-14 pb-20 pt-10 lg:grid-cols-12 lg:gap-10 lg:pt-16">
                    <div class="lg:col-span-6">
                        <span class="rently-reveal inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/80 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-500 dark:border-gray-800 dark:bg-gray-900/70 dark:text-gray-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ __('Rental management, in KES') }}
                        </span>

                        <h1 class="rently-reveal rently-delay-1 mt-6 text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl lg:text-[3.5rem]">
                            {{ __('Every unit, every invoice,') }}
                            <span class="bg-gradient-to-r from-indigo-600 via-indigo-500 to-sky-500 bg-clip-text text-transparent dark:from-indigo-300 dark:via-indigo-200 dark:to-sky-300">{{ __('one calm place.') }}</span>
                        </h1>

                        <p class="rently-reveal rently-delay-2 mt-6 max-w-lg text-base leading-relaxed text-slate-600 sm:text-lg dark:text-gray-400">
                            {{ __('Leases, security deposits, rent invoices, payments and receipts — organised with quiet precision, so managing your properties feels lighter, not busier.') }}
                        </p>

                        <div class="rently-reveal rently-delay-3 mt-9 flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-indigo-200/70 transition hover:bg-indigo-500 dark:shadow-none">
                                    {{ __('Open your dashboard') }}
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-indigo-200/70 transition hover:bg-indigo-500 dark:shadow-none">
                                        {{ __('Create an account') }}
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                @endif

                                <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                                    {{ __('I already have an account') }}
                                </a>
                            @endauth
                        </div>

                        <p class="rently-reveal rently-delay-3 mt-6 text-xs text-slate-500 dark:text-gray-400">
                            {{ __('Private by design — every account sees only its own portfolio.') }}
                        </p>
                    </div>

                    {{-- Product preview --}}
                    <div class="rently-reveal rently-delay-2 relative lg:col-span-6">
                        <div class="pointer-events-none absolute -inset-8 -z-10 rounded-[3rem] bg-gradient-to-tr from-indigo-100/80 via-white to-sky-100/70 blur-2xl dark:from-indigo-950/50 dark:via-gray-900 dark:to-sky-950/40"></div>

                        <div class="rounded-2xl border border-slate-200/90 bg-white/90 p-5 shadow-xl shadow-slate-300/40 backdrop-blur sm:p-6 dark:border-gray-800 dark:bg-gray-900/90 dark:shadow-none">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400 dark:text-gray-500">{{ __('Lease') }}</p>
                                    <p class="mt-1.5 text-lg font-semibold tracking-tight">{{ __('A2 · Kileleshwa Heights') }}</p>
                                    <p class="text-sm text-slate-500 dark:text-gray-400">{{ __('Grace Mwangi') }}</p>
                                </div>

                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('Active') }}
                                </span>
                            </div>

                            <dl class="mt-6 divide-y divide-slate-100 text-sm dark:divide-gray-800">
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <dt class="text-slate-500 dark:text-gray-400">{{ __('Monthly rent') }}</dt>
                                    <dd class="font-medium tabular-nums">{{ __('KES 48,000') }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <dt class="text-slate-500 dark:text-gray-400">{{ __('Security deposit') }}</dt>
                                    <dd class="flex items-center gap-2 font-medium tabular-nums">
                                        {{ __('KES 48,000') }}
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-gray-800 dark:text-gray-300">{{ __('Paid') }}</span>
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <dt class="text-slate-500 dark:text-gray-400">{{ __('INV-0009 · This month') }}</dt>
                                    <dd class="flex items-center gap-2 font-medium tabular-nums">
                                        {{ __('KES 48,000') }}
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">{{ __('Paid') }}</span>
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-4 rounded-xl bg-slate-50 p-4 dark:bg-gray-800/60">
                                <div class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 dark:text-gray-400">
                                    <span>{{ __('Collected this month') }}</span>
                                    <span class="tabular-nums">{{ __('KES 312,000') }}</span>
                                </div>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-200/80 dark:bg-gray-700">
                                    <div class="h-full w-[78%] rounded-full bg-gradient-to-r from-indigo-500 to-sky-400"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-xl border border-slate-200/90 bg-white px-4 py-3 shadow-sm shadow-slate-300/30 sm:ml-10 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-300">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                                    </svg>
                                </span>

                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-slate-400 dark:text-gray-500">{{ __('Receipt · RCT-0012') }}</p>
                                    <p class="text-sm font-semibold tabular-nums">{{ __('KES 48,000') }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-xs">
                                <span class="rounded-full bg-sky-50 px-2 py-0.5 font-medium text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">{{ __('M-Pesa') }}</span>
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">{{ __('Settled') }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Features --}}
                <section id="features" class="border-t border-slate-200/80 pt-16 dark:border-gray-800">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <h2 class="max-w-md text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Everything a tenancy needs. Nothing it does not.') }}</h2>
                        <p class="max-w-sm text-sm leading-relaxed text-slate-500 dark:text-gray-400">{{ __('One connected flow from move-in to move-out, with the paperwork already handled.') }}</p>
                    </div>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            [
                                'title' => __('Leases & deposits'),
                                'body' => __('Assign a tenant to a vacant unit and the deposit and first month are invoiced automatically.'),
                                'icon' => 'M9 12h6m-6 4h6m2.25 5.25H6.75A2.25 2.25 0 014.5 19V5.25A2.25 2.25 0 016.75 3h6.879a2.25 2.25 0 011.591.659l3.621 3.621a2.25 2.25 0 01.659 1.591V19a2.25 2.25 0 01-2.25 2.25z',
                            ],
                            [
                                'title' => __('Invoices & receipts'),
                                'body' => __('Numbered per account, tracked to the shilling, and printable as clean PDF documents.'),
                                'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
                            ],
                            [
                                'title' => __('Payment ledger'),
                                'body' => __('Full or partial payments, voided with a trail, and ready for bank or M-Pesa collection.'),
                                'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                            ],
                            [
                                'title' => __('Deposits settled'),
                                'body' => __('Record damages and refunds once at move-out, with the maths shown before you confirm.'),
                                'icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.248-8.25-3.286z',
                            ],
                        ] as $feature)
                            <div class="group rounded-2xl border border-slate-200/80 bg-white p-5 transition hover:border-indigo-200 hover:shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:hover:border-indigo-900">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-100 dark:bg-indigo-950/50 dark:text-indigo-300 dark:group-hover:bg-indigo-950/80">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}" />
                                    </svg>
                                </span>

                                <h3 class="mt-4 text-sm font-semibold tracking-tight">{{ $feature['title'] }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-gray-400">{{ $feature['body'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- How it works --}}
                <section id="how" class="mt-20 rounded-3xl border border-slate-200/80 bg-white/70 px-6 py-10 sm:px-10 dark:border-gray-800 dark:bg-gray-900/60">
                    <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Three steps, then it just runs.') }}</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-500 dark:text-gray-400">{{ __('Set up your portfolio once. After that, a lease is a few clicks and the numbers take care of themselves.') }}</p>

                    <ol class="mt-10 grid gap-8 sm:grid-cols-3">
                        @foreach ([
                            ['step' => '01', 'title' => __('Add properties and units'), 'body' => __('Name each building, its units, and the monthly rent in KES.')],
                            ['step' => '02', 'title' => __('Lease a vacant unit'), 'body' => __('Pick the tenant, set the deposit, and issue the first invoices.')],
                            ['step' => '03', 'title' => __('Collect and settle'), 'body' => __('Record payments and receipts, then close the tenancy cleanly.')],
                        ] as $item)
                            <li class="border-t border-slate-200 pt-5 dark:border-gray-800">
                                <span class="text-xs font-semibold tabular-nums tracking-[0.16em] text-indigo-500 dark:text-indigo-300">{{ $item['step'] }}</span>
                                <h3 class="mt-2 text-base font-semibold tracking-tight">{{ $item['title'] }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-gray-400">{{ $item['body'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- Closing call to action --}}
                <section class="relative mt-20 overflow-hidden rounded-3xl bg-slate-900 px-6 py-12 text-white sm:px-12 dark:bg-gray-900 dark:ring-1 dark:ring-gray-800">
                    <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-indigo-500/25 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-64 w-64 rounded-full bg-sky-400/20 blur-3xl"></div>

                    <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Ready when you are.') }}</h2>
                            <p class="mt-2 max-w-md text-sm leading-relaxed text-slate-300">{{ __('Set up your first property in a couple of minutes — no spreadsheets, no clutter.') }}</p>
                        </div>

                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex w-fit items-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-100">
                                {{ __('Open your dashboard') }}
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3" />
                                </svg>
                            </a>
                        @else
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="inline-flex w-fit items-center gap-2 rounded-lg bg-white px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-slate-100">
                                    {{ __('Create an account') }}
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3" />
                                    </svg>
                                </a>
                            @endif
                        @endauth
                    </div>
                </section>
            </main>

            <footer class="border-t border-slate-200/80 dark:border-gray-800">
                <div class="mx-auto flex max-w-6xl flex-col gap-3 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 dark:text-gray-500">
                    <p>&copy; {{ now()->year }} {{ config('app.name', 'Rently') }} · {{ __('Rental management, quietly done.') }}</p>

                    <div class="flex items-center gap-5">
                        <a href="#features" class="transition hover:text-slate-800 dark:hover:text-gray-200">{{ __('Features') }}</a>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="transition hover:text-slate-800 dark:hover:text-gray-200">{{ auth()->check() ? __('Dashboard') : __('Log in') }}</a>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
