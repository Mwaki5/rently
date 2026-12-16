<div>
    <!-- Life is available only in the present moment. - Thich Nhat Hanh -->
</div>
@props([
    'action',
    'value' => '',
    'placeholder' => 'Search records',
    'filters' => [],
    'inputId' => 'list-search',
])

@php
    $clearFilters = array_filter($filters, fn (mixed $filter): bool => $filter !== null && $filter !== '');
    $clearUrl = $action.($clearFilters === [] ? '' : '?'.http_build_query($clearFilters));
@endphp

<form method="GET" action="{{ $action }}" role="search" class="flex flex-wrap items-center gap-2">
    @foreach ($filters as $name => $filter)
        @if ($filter !== null && $filter !== '')
            <input type="hidden" name="{{ $name }}" value="{{ $filter }}">
        @endif
    @endforeach

    <label for="{{ $inputId }}" class="sr-only">{{ __('Search') }}</label>
    <x-text-input
        :id="$inputId"
        name="q"
        type="search"
        :value="$value"
        :placeholder="$placeholder"
        maxlength="100"
        class="w-full sm:w-72"
    />
    <x-primary-button>{{ __('Search') }}</x-primary-button>

    @if ($value !== '')
        <a href="{{ $clearUrl }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">
            {{ __('Clear') }}
        </a>
    @endif
</form>
