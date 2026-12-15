@props(['status'])

@php
    $status = $status instanceof \App\Enums\TenantStatus
        ? $status
        : \App\Enums\TenantStatus::from((string) $status);

    $classes = match ($status) {
        \App\Enums\TenantStatus::Active => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
        \App\Enums\TenantStatus::Ended => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>
