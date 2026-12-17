<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Payments report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @php
        $filters = array_filter([
            __('Search') => $search,
            __('Status') => $status !== null ? \App\Enums\PaymentStatus::tryFrom($status)?->label() : null,
            __('Channel') => $channel !== null ? \App\Enums\PaymentChannel::tryFrom($channel)?->label() : null,
            __('Paid from') => $from ?? null,
            __('Paid to') => $to ?? null,
        ]);
    @endphp

    @include('pdf.reports.partials.header', [
        'title' => __('Payments'),
        'filters' => $filters,
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Payments') => number_format($payments->count()),
        __('Settled') => \App\Support\Money::format($payments->filter(fn ($payment): bool => $payment->isSettled())->sum(fn ($payment): float => (float) $payment->amount), $account->currency, 2),
        __('Pending') => \App\Support\Money::format($payments->filter(fn ($payment): bool => $payment->isPending())->sum(fn ($payment): float => (float) $payment->amount), $account->currency, 2),
        __('Voided') => number_format($payments->filter(fn ($payment): bool => $payment->isVoided())->count()),
    ]])

    @if ($payments->isEmpty())
        <div class="empty">{{ __('No payments to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Receipt') }}</th>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Tenant') }}</th>
                    <th>{{ __('Method') }}</th>
                    <th>{{ __('Reference') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    @php
                        $statusClass = match (true) {
                            $payment->isVoided() => 'gray',
                            $payment->isFailed() => 'red',
                            $payment->isPending() => 'amber',
                            default => 'green',
                        };
                        $invoice = $payment->invoice;
                        $reference = $payment->reference ?? $payment->provider_reference;
                    @endphp
                    <tr>
                        <td><strong>{{ $payment->number }}</strong></td>
                        <td class="nowrap">{{ $payment->paid_on->format('j M Y') }}</td>
                        <td>
                            {{ $invoice?->lease?->tenant?->name ?? '—' }}
                            @if ($invoice)
                                <div class="sub">{{ $invoice->number }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $payment->method->label() }}
                            <div class="sub">{{ $payment->channel->label() }}</div>
                        </td>
                        <td>{{ $reference ?: '—' }}</td>
                        <td><span class="badge {{ $statusClass }}">{{ $payment->isVoided() ? __('Voided') : $payment->status->label() }}</span></td>
                        <td>{{ \App\Support\Money::format((float) $payment->amount, $account->currency, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
