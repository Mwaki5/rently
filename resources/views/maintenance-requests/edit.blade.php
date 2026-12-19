<x-app-layout>
    <div class="px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl space-y-6">
            <x-page-header
                :title="__('Edit maintenance request')"
                :subtitle="$maintenanceRequest->title"
            >
                <a href="{{ route('maintenance-requests.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">
                    {{ __('Back to requests') }}
                </a>
            </x-page-header>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none sm:p-6">
                @include('maintenance-requests.partials.form', [
                    'action' => route('maintenance-requests.update', $maintenanceRequest),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                    'maintenanceRequest' => $maintenanceRequest,
                    'modal' => null,
                    'prefix' => 'maintenance-request-edit-page',
                ])
            </div>
        </div>
    </div>
</x-app-layout>
