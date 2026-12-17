<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Tenants report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @include('pdf.reports.partials.header', [
        'title' => __('Tenants'),
        'filters' => array_filter([__('Search') => $search]),
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Tenants') => number_format($tenants->count()),
        __('Active') => number_format($tenants->filter(fn ($tenant): bool => $tenant->isActive())->count()),
        __('Ended') => number_format($tenants->reject(fn ($tenant): bool => $tenant->isActive())->count()),
    ]])

    @if ($tenants->isEmpty())
        <div class="empty">{{ __('No tenants to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Tenant') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Unit') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Move-in') }}</th>
                    <th>{{ __('Move-out') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tenants as $tenant)
                    <tr>
                        <td>
                            <strong>{{ $tenant->name }}</strong>
                            @if ($tenant->phone)
                                <div class="sub">{{ $tenant->phone }}</div>
                            @endif
                        </td>
                        <td>{{ $tenant->email ?? '—' }}</td>
                        <td>
                            @if ($tenant->unit)
                                {{ $tenant->unit->name }}
                                <div class="sub">{{ $tenant->unit->property?->name }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td><span class="badge {{ $tenant->isActive() ? 'green' : 'gray' }}">{{ $tenant->status->label() }}</span></td>
                        <td class="nowrap">{{ $tenant->move_in_date->format('j M Y') }}</td>
                        <td class="nowrap">{{ $tenant->move_out_date?->format('j M Y') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
