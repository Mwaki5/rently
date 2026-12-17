@props([
    'name',
    'title',
    'description' => null,
    'action',
    'method' => 'DELETE',
    'confirmLabel' => null,
    'tone' => 'danger',
])

@php
    $isPrimary = $tone === 'primary';
@endphp

<x-modal :name="$name" max-width="md" focusable>
    <form method="POST" action="{{ $action }}" class="p-6">
        @csrf
        @method($method)

        <div class="flex items-start gap-4">
            <span @class([
                'flex h-11 w-11 shrink-0 items-center justify-center rounded-full',
                'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300' => $isPrimary,
                'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300' => ! $isPrimary,
            ])>
                @if ($isPrimary)
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                @else
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.34 3.94l-7.5 12.99A1.5 1.5 0 004.14 19.5h15.72a1.5 1.5 0 001.3-2.57l-7.5-12.99a1.5 1.5 0 00-2.6 0z" />
                    </svg>
                @endif
            </span>

            <div class="min-w-0">
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>

                @if ($description)
                    <p class="mt-1 text-sm text-slate-500 dark:text-gray-400">{{ $description }}</p>
                @endif
            </div>
        </div>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <button
                type="button"
                x-on:click="$dispatch('close-modal', @js($name))"
                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
            >
                {{ __('Cancel') }}
            </button>

            <button
                type="submit"
                @class([
                    'inline-flex items-center rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-gray-950',
                    'bg-indigo-600 hover:bg-indigo-500 focus:ring-indigo-500' => $isPrimary,
                    'bg-rose-600 hover:bg-rose-500 focus:ring-rose-500' => ! $isPrimary,
                ])
            >
                {{ $confirmLabel ?? __('Delete') }}
            </button>
        </div>
    </form>
</x-modal>
