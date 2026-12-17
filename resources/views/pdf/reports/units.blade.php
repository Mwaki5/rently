<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Units report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @include('pdf.reports.partials.header', [
        'title' => __('Units'),
        'filters' => array_filter([__('Search') => $search]),
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Units') => number_format($units->count()),
        __('Vacant') => number_format($units->filter(fn ($unit): bool => $unit->status === \App\Enums\UnitStatus::Vacant)->count()),
        __('Occupied') => number_format($units->filter(fn ($unit): bool => $unit->status === \App\Enums\UnitStatus::Occupied)->count()),
        __('Rent roll') => \App\Support\Money::format((float) $units->sum('monthly_rent'), $account->currency, 2),
    ]])

    @if ($units->isEmpty())
        <div class="empty">{{ __('No units to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Unit') }}</th>
                    <th>{{ __('Property') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Tenant') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th class="right">{{ __('Monthly rent') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($units as $unit)
                    @php
                        $statusClass = match ($unit->status) {
                            \App\Enums\UnitStatus::Vacant => 'green',
                            \App\Enums\UnitStatus::Occupied => 'amber',
                            \App\Enums\UnitStatus::Maintenance => 'red',
                            default => '',
                        };
                    @endphp
                    <tr>
                        <td><strong>{{ $unit->name }}</strong></td>
                        <td>{{ $unit->property?->name ?? '—' }}</td>
                        <td>{{ $unit->unitType?->name ?? '—' }}</td>
                        <td>{{ $unit->activeTenant?->name ?? '—' }}</td>
                        <td><span class="badge {{ $statusClass }}">{{ $unit->status->label() }}</span></td>
                        <td class="right">{{ \App\Support\Money::format((float) $unit->monthly_rent, $account->currency, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
