<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Leases report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @php
        $filters = array_filter([
            __('Search') => $search,
            __('Status') => $status !== null ? \App\Enums\LeaseStatus::tryFrom($status)?->label() : null,
            __('Started from') => $from ?? null,
            __('Started to') => $to ?? null,
        ]);
        $activeLeases = $leases->filter(fn ($lease): bool => $lease->isActive());
    @endphp

    @include('pdf.reports.partials.header', [
        'title' => __('Leases'),
        'filters' => $filters,
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Leases') => number_format($leases->count()),
        __('Active') => number_format($activeLeases->count()),
        __('Ended') => number_format($leases->count() - $activeLeases->count()),
        __('Active rent roll') => \App\Support\Money::format((float) $activeLeases->sum('monthly_rent'), $account->currency, 2),
        __('Deposits held') => \App\Support\Money::format($leases->sum(fn ($lease): float => $lease->depositHeld()), $account->currency, 2),
        __('Outstanding') => \App\Support\Money::format($leases->sum(fn ($lease): float => $lease->outstandingBalance()), $account->currency, 2),
    ]])

    @if ($leases->isEmpty())
        <div class="empty">{{ __('No leases to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Tenant') }}</th>
                    <th>{{ __('Unit') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Start') }}</th>
                    <th>{{ __('End') }}</th>
                    <th>{{ __('Rent') }}</th>
                    <th>{{ __('Deposit held') }}</th>
                    <th>{{ __('Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($leases as $lease)
                    @php
                        $endDate = $lease->ended_on ?? $lease->ends_on;
                    @endphp
                    <tr>
                        <td>{{ $lease->tenant?->name ?? '—' }}</td>
                        <td>
                            {{ $lease->unit?->name ?? '—' }}
                            @if ($lease->unit?->property)
                                <div class="sub">{{ $lease->unit->property->name }}</div>
                            @endif
                        </td>
                        <td><span class="badge {{ $lease->isActive() ? 'green' : 'gray' }}">{{ $lease->status->label() }}</span></td>
                        <td class="nowrap">{{ $lease->starts_on->format('j M Y') }}</td>
                        <td class="nowrap">{{ $endDate?->format('j M Y') ?? '—' }}</td>
                        <td>{{ \App\Support\Money::format((float) $lease->monthly_rent, $account->currency, 2) }}</td>
                        <td>{{ \App\Support\Money::format($lease->depositHeld(), $account->currency, 2) }}</td>
                        <td>{{ \App\Support\Money::format($lease->outstandingBalance(), $account->currency, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
