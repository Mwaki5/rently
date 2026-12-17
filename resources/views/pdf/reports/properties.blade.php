<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Properties report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @include('pdf.reports.partials.header', [
        'title' => __('Properties'),
        'filters' => array_filter([__('Search') => $search]),
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Properties') => number_format($properties->count()),
        __('Units') => number_format((int) $properties->sum('units_count')),
        __('Vacant units') => number_format((int) $properties->sum('vacant_units_count')),
        __('Occupied units') => number_format((int) $properties->sum('occupied_units_count')),
    ]])

    @if ($properties->isEmpty())
        <div class="empty">{{ __('No properties to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Property') }}</th>
                    <th>{{ __('Location') }}</th>
                    <th class="right">{{ __('Units') }}</th>
                    <th class="right">{{ __('Vacant') }}</th>
                    <th class="right">{{ __('Occupied') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($properties as $property)
                    <tr>
                        <td><strong>{{ $property->name }}</strong></td>
                        <td>{{ collect([$property->address_line, $property->city, $property->region])->filter()->implode(', ') ?: '—' }}</td>
                        <td class="right">{{ $property->units_count }}</td>
                        <td class="right">{{ $property->vacant_units_count }}</td>
                        <td class="right">{{ $property->occupied_units_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
