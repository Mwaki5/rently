<table class="report-header">
    <tr>
        <td>
            <div class="brand">{{ $account->name }}</div>
            <div class="muted">{{ __('Rental management report') }}</div>
        </td>
        <td>
            <div class="report-title">{{ $title }}</div>
            <div class="report-meta">{{ __('Generated :date', ['date' => $generatedAt->format('j M Y, H:i')]) }}</div>
        </td>
    </tr>
</table>

@if (! empty($filters))
    <div class="filters">
        @foreach ($filters as $label => $value)
            <span class="filter">{{ $label }}: {{ $value }}</span>
        @endforeach
    </div>
@endif
