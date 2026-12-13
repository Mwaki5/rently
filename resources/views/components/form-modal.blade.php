@props([
    'name',
    'title',
    'subtitle' => null,
    'show' => false,
    'maxWidth' => '2xl',
])

<x-modal :name="$name" :show="$show" :max-width="$maxWidth" focusable>
    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5 dark:border-gray-800">
        <div class="min-w-0">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>

            @if ($subtitle)
                <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>

        <button
            type="button"
            x-on:click="$dispatch('close-modal', @js($name))"
            class="-me-2 -mt-1 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-gray-800 dark:hover:text-gray-200"
            aria-label="{{ __('Close') }}"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="px-6 py-5">
        {{ $slot }}
    </div>
</x-modal>
