<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Invoices report') }}</title>
    @include('pdf.reports.partials.styles')
</head>
<body>
    @php
        $filters = array_filter([
            __('Search') => $search,
            __('Status') => $status !== null ? \App\Enums\InvoiceStatus::tryFrom($status)?->label() : null,
            __('Issued from') => $from ?? null,
            __('Issued to') => $to ?? null,
        ]);
        $billed = $invoices->reject(fn ($invoice): bool => $invoice->isVoided());
    @endphp

    @include('pdf.reports.partials.header', [
        'title' => __('Invoices'),
        'filters' => $filters,
    ])

    @include('pdf.reports.partials.summary', ['summary' => [
        __('Invoices') => number_format($invoices->count()),
        __('Billed') => \App\Support\Money::format((float) $billed->sum('total_amount'), $account->currency, 2),
        __('Paid') => \App\Support\Money::format((float) $billed->sum('amount_paid'), $account->currency, 2),
        __('Outstanding') => \App\Support\Money::format($billed->sum(fn ($invoice): float => $invoice->balance()), $account->currency, 2),
    ]])

    @if ($invoices->isEmpty())
        <div class="empty">{{ __('No invoices to show.') }}</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>{{ __('Invoice') }}</th>
                    <th>{{ __('Tenant') }}</th>
                    <th>{{ __('Issued') }}</th>
                    <th>{{ __('Due') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Total') }}</th>
                    <th>{{ __('Paid') }}</th>
                    <th>{{ __('Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    @php
                        $statusClass = match (true) {
                            $invoice->isVoided() => 'gray',
                            $invoice->isOverdue() => 'red',
                            $invoice->status === \App\Enums\InvoiceStatus::Paid => 'green',
                            $invoice->status === \App\Enums\InvoiceStatus::Partial => 'amber',
                            default => '',
                        };
                        $unit = $invoice->lease?->unit;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $invoice->number }}</strong>
                            <div class="sub">{{ $invoice->type->label() }}</div>
                        </td>
                        <td>
                            {{ $invoice->tenant?->name ?? '—' }}
                            @if ($unit)
                                <div class="sub">{{ $unit->name }} · {{ $unit->property?->name }}</div>
                            @endif
                        </td>
                        <td class="nowrap">{{ $invoice->issued_on->format('j M Y') }}</td>
                        <td class="nowrap">{{ $invoice->due_on->format('j M Y') }}</td>
                        <td><span class="badge {{ $statusClass }}">{{ $invoice->isOverdue() ? __('Overdue') : $invoice->status->label() }}</span></td>
                        <td>{{ \App\Support\Money::format((float) $invoice->total_amount, $account->currency, 2) }}</td>
                        <td>{{ \App\Support\Money::format((float) $invoice->amount_paid, $account->currency, 2) }}</td>
                        <td>{{ \App\Support\Money::format($invoice->balance(), $account->currency, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @include('pdf.reports.partials.footer')
</body>
</html>
