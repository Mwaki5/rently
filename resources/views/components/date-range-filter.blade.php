@props([
    'action',
    'from' => null,
    'to' => null,
    'filters' => [],
    'inputId' => 'date-range',
])

@php
    $clearFilters = array_filter($filters, fn (mixed $filter): bool => $filter !== null && $filter !== '');
    $clearUrl = $action.($clearFilters === [] ? '' : '?'.http_build_query($clearFilters));
@endphp

<form method="GET" action="{{ $action }}" class="flex flex-wrap items-end gap-2">
    @foreach ($filters as $name => $filter)
        @if ($filter !== null && $filter !== '')
            <input type="hidden" name="{{ $name }}" value="{{ $filter }}">
        @endif
    @endforeach

    <div>
        <label for="{{ $inputId }}-from" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('From') }}</label>
        <x-text-input
            :id="$inputId.'-from'"
            name="from"
            type="date"
            :value="$from"
            class="mt-1 block py-1.5 text-sm"
        />
    </div>

    <div>
        <label for="{{ $inputId }}-to" class="block text-xs font-semibold text-slate-500 dark:text-gray-400">{{ __('To') }}</label>
        <x-text-input
            :id="$inputId.'-to'"
            name="to"
            type="date"
            :value="$to"
            class="mt-1 block py-1.5 text-sm"
        />
    </div>

    <x-secondary-button type="submit">{{ __('Apply') }}</x-secondary-button>

    @if ($from || $to)
        <a href="{{ $clearUrl }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-gray-400 dark:hover:text-gray-200">{{ __('Clear dates') }}</a>
    @endif
</form>
