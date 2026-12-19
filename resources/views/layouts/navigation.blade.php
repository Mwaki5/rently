<aside
    x-cloak
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[#0b1220] text-slate-300 transition-transform duration-200 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
>
    <!-- Brand -->
    <div class="flex h-20 shrink-0 items-center gap-3 px-5">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-950/40">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
        </span>

        <div class="min-w-0">
            <p class="truncate text-base font-semibold tracking-tight text-white">{{ config('app.name', 'Rently') }}</p>
            <p class="text-[10px] font-medium uppercase tracking-[0.22em] text-slate-500">
                {{ $navUser?->isSuperAdmin() ? __('Platform admin') : __('Rental management') }}
            </p>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @if ($navUser?->isSuperAdmin())
            <x-sidebar-link :href="route('admin.dashboard')" icon="dashboard" :active="request()->routeIs('admin.dashboard')">
                {{ __('Overview') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('admin.approvals.index')" icon="clock" :active="request()->routeIs('admin.approvals.*')">
                {{ __('Approvals') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('admin.accounts.index')" icon="building" :active="request()->routeIs('admin.accounts.*')">
                {{ __('Accounts') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('admin.users.index')" icon="tenants" :active="request()->routeIs('admin.users.*')">
                {{ __('Users') }}
            </x-sidebar-link>

            <p class="px-3 pt-5 pb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Oversight') }}</p>

            <x-sidebar-link :href="route('admin.audit-logs.index')" icon="clock" :active="request()->routeIs('admin.audit-logs.*')">
                {{ __('Audit log') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('admin.impersonations.index')" icon="shield" :active="request()->routeIs('admin.impersonations.*')">
                {{ __('Impersonations') }}
            </x-sidebar-link>
        @elseif ($navUser?->isOwner())
            <x-sidebar-link :href="route('dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-sidebar-link>

            <p class="px-3 pt-5 pb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Portfolio') }}</p>

            <x-sidebar-link :href="route('properties.index')" icon="building" :active="request()->routeIs('properties.*')">
                {{ __('Properties') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('unit-types.index')" icon="types" :active="request()->routeIs('unit-types.*')">
                {{ __('Unit types') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('units.index')" icon="units" :active="request()->routeIs('units.*')">
                {{ __('Units') }}
            </x-sidebar-link>

            <p class="px-3 pt-5 pb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Leasing & money') }}</p>

            <x-sidebar-link :href="route('tenants.index')" icon="tenants" :active="request()->routeIs('tenants.*')">
                {{ __('Tenants') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('leases.index')" icon="leases" :active="request()->routeIs('leases.*')">
                {{ __('Leases') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('maintenance-requests.index')" icon="wrench" :active="request()->routeIs('maintenance-requests.*')">
                {{ __('Maintenance') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('invoices.index')" icon="invoice" :active="request()->routeIs('invoices.*')">
                {{ __('Invoices') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('payments.index')" icon="payments" :active="request()->routeIs('payments.*')">
                {{ __('Payments') }}
            </x-sidebar-link>

            <p class="px-3 pt-5 pb-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Account') }}</p>

            <x-sidebar-link :href="route('account.settings.edit')" icon="settings" :active="request()->routeIs('account.settings.*')">
                {{ __('Account settings') }}
            </x-sidebar-link>

            <x-sidebar-link :href="route('audit-logs.index')" icon="clock" :active="request()->routeIs('audit-logs.*')">
                {{ __('Audit log') }}
            </x-sidebar-link>
        @endif

        <div class="my-4 border-t border-white/5" role="presentation"></div>

        <x-sidebar-link :href="route('profile.edit')" icon="key" :active="request()->routeIs('profile.*')">
            {{ __('Profile & password') }}
        </x-sidebar-link>
    </nav>

    <!-- Account context -->
    <div class="border-t border-white/5 px-5 py-4">
        @if ($navAccount)
            <p class="truncate text-xs font-medium text-slate-300">{{ $navAccount->name }}</p>
            <p class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.18em] text-slate-500">
                {{ $navAccount->type->label() }}
            </p>
        @else
            <p class="truncate text-xs font-medium text-slate-300">{{ config('app.name', 'Rently') }}</p>
            <p class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.18em] text-slate-500">
                {{ $navUser?->role?->label() ?? __('Platform') }}
            </p>
        @endif
    </div>
</aside>
