<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Unit types report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @include('pdf.reports.partials.header', [
        'title' => __('Unit types'),
        'filters' => [],
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Unit types') => number_format($unitTypes->count()),
        __('Units using a type') => number_format((int) $unitTypes->sum('units_count')),
        __('With a suggested deposit') => number_format($unitTypes->filter(fn ($type): bool => (float) $type->deposit_amount > 0)->count()),
    ]])

    @if ($unitTypes->isEmpty())
        <div class="empty">{{ __('No unit types to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Type') }}</th>
                    <th class="right">{{ __('Monthly rent') }}</th>
                    <th class="right">{{ __('Suggested deposit') }}</th>
                    <th class="right">{{ __('Units in use') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unitTypes as $type)
                    <tr>
                        <td>
                            <strong>{{ $type->name }}</strong>
                            @if ($type->description)
                                <div class="sub">{{ $type->description }}</div>
                            @endif
                        </td>
                        <td class="right">{{ \App\Support\Money::format((float) $type->monthly_rent, $account->currency, 2) }}</td>
                        <td class="right">{{ \App\Support\Money::format((float) $type->deposit_amount, $account->currency, 2) }}</td>
                        <td class="right">{{ $type->units_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
