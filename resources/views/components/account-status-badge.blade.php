@props(['status'])

@php
    $status = $status instanceof \App\Enums\AccountStatus
        ? $status
        : \App\Enums\AccountStatus::from((string) $status);

    $classes = match ($status) {
        \App\Enums\AccountStatus::Active => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        \App\Enums\AccountStatus::Pending => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        \App\Enums\AccountStatus::Suspended => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>
