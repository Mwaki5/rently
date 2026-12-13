@props(['status'])

@php
    $status = $status instanceof \App\Enums\UnitStatus
        ? $status
        : \App\Enums\UnitStatus::from((string) $status);

    $classes = match ($status) {
        \App\Enums\UnitStatus::Vacant => 'bg-green-100 text-green-800 dark:bg-green-950/60 dark:text-green-300',
        \App\Enums\UnitStatus::Occupied => 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300',
        \App\Enums\UnitStatus::Reserved => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
        \App\Enums\UnitStatus::Maintenance => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>
