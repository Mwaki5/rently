@props(['label', 'value' => null, 'hint' => null, 'tone' => 'indigo', 'progress' => null])

@php
    $toneClasses = match ($tone) {
        'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-300',
        'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300',
        'green' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-300',
        'red' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300',
        'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300',
        default => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300',
    };
@endphp

<div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm shadow-slate-200/50 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none">
    <div class="flex items-start justify-between gap-4">
        <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-500 dark:text-gray-400">{{ $label }}</p>

        @if (isset($icon))
            <span @class(['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', $toneClasses])>
                {{ $icon }}
            </span>
        @endif
    </div>

    <div class="mt-3 text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
        {{ $value ?? $slot }}
    </div>

    @if ($hint)
        <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">{{ $hint }}</p>
    @endif

    @if ($progress !== null)
        <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-gray-800">
            <div class="h-full rounded-full bg-sky-400" style="width: {{ max(0, min(100, (int) $progress)) }}%"></div>
        </div>
    @endif
</div>
