<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-page-header
                :title="__('Edit unit')"
                :subtitle="__(':unit in :property', ['unit' => $unit->name, 'property' => $property->name])"
            />

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @include('units.partials.form', [
                    'action' => route('properties.units.update', [$property, $unit]),
                    'method' => 'PATCH',
                    'submitLabel' => __('Save changes'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
