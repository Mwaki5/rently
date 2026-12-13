@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-gray-700 dark:bg-gray-800']) }}>
    @if (isset($icon))
        <div class="flex h-12 w-12 items-center justify-center rounded-full border border-slate-200 text-slate-400 dark:border-gray-700 dark:text-gray-500">
            {{ $icon }}
        </div>
    @endif

    <h3 @class(['text-base font-semibold text-gray-900 dark:text-gray-100', 'mt-4' => isset($icon)])>{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-gray-400">{{ $description }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
