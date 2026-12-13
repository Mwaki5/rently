<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-page-header
                :title="__('Add property')"
                :subtitle="__('Create a rental building for :account.', ['account' => $account->name])"
            />

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @include('properties.partials.form', [
                    'action' => route('properties.store'),
                    'method' => 'POST',
                    'submitLabel' => __('Create property'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
