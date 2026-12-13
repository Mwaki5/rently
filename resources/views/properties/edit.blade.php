<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-page-header
                :title="__('Edit property')"
                :subtitle="$property->name"
            />

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @include('properties.partials.form', [
                    'action' => route('properties.update', $property),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
