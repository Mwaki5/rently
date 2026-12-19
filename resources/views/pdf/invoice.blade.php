<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 36px 40px;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 12px;
            color: #1f2937;
            line-height: 1.5;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .header td { vertical-align: top; }

        .logo { max-height: 46px; max-width: 150px; margin-bottom: 6px; }

        .brand { font-size: 20px; font-weight: bold; color: #4f46e5; }

        .muted { color: #6b7280; font-size: 11px; }

        .doc-title {
            text-align: right;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #111827;
        }

        .doc-number { text-align: right; font-size: 13px; font-weight: bold; margin-top: 2px; }

        .meta { width: 100%; margin-bottom: 24px; }

        .meta td { vertical-align: top; width: 50%; }

        .label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6b7280;
            margin-bottom: 2px;
        }

        .value { font-size: 12px; font-weight: bold; color: #111827; }

        table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }

        table.items th {
            background: #f3f4f6;
            text-align: left;
            font-size: 9px;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #4b5563;
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
        }

        table.items th.right, table.items td.right { text-align: right; }

        table.items td {
            padding: 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 12px;
        }

        table.totals { width: 240px; margin-left: auto; border-collapse: collapse; }

        table.totals td { padding: 5px 10px; font-size: 12px; }

        table.totals td.right { text-align: right; }

        table.totals tr.grand td {
            border-top: 2px solid #4f46e5;
            font-weight: bold;
            font-size: 14px;
            padding-top: 8px;
        }

        .status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            background: #e0e7ff;
            color: #3730a3;
        }

        .status.paid { background: #d1fae5; color: #065f46; }

        .status.partial { background: #fef3c7; color: #92400e; }

        .status.void { background: #e5e7eb; color: #4b5563; }

        .status.overdue { background: #ffe4e6; color: #9f1239; }

        .notes {
            margin-top: 24px;
            padding: 10px 12px;
            background: #f9fafb;
            border-left: 3px solid #d1d5db;
            font-size: 11px;
            color: #4b5563;
        }

        .footer {
            margin-top: 32px;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
        }

        .payments { width: 100%; border-collapse: collapse; margin-top: 24px; }

        .payments th {
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #4b5563;
            border-bottom: 1px solid #e5e7eb;
            padding: 6px 8px;
        }

        .payments td { padding: 6px 8px; border-bottom: 1px solid #f3f4f6; font-size: 11px; }

        .payments .right { text-align: right; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @php
                    $logo = $account->logoDataUri();
                @endphp
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="logo">
                @endif
                <div class="brand">{{ $account->name }}</div>
                <div class="muted">{{ __('Rental invoice') }}</div>
                @foreach ($account->documentContactLines() as $line)
                    <div class="muted">{{ $line }}</div>
                @endforeach
            </td>
            <td>
                <div class="doc-title">{{ $invoice->type === \App\Enums\InvoiceType::Deposit ? __('Deposit invoice') : __('Rent invoice') }}</div>
                <div class="doc-number">{{ $invoice->number }}</div>
                <div style="text-align: right; margin-top: 6px;">
                    @php
                        $statusClass = match (true) {
                            $invoice->isVoided() => 'void',
                            $invoice->isOverdue() => 'overdue',
                            $invoice->status === \App\Enums\InvoiceStatus::Paid => 'paid',
                            $invoice->status === \App\Enums\InvoiceStatus::Partial => 'partial',
                            default => '',
                        };
                    @endphp
                    <span class="status {{ $statusClass }}">{{ $invoice->isOverdue() ? __('Overdue') : $invoice->status->label() }}</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <div class="label">{{ __('Billed to') }}</div>
                <div class="value">{{ $tenant?->name ?? '—' }}</div>
                @if ($tenant?->phone)
                    <div>{{ $tenant->phone }}</div>
                @endif
                @if ($tenant?->email)
                    <div>{{ $tenant->email }}</div>
                @endif
            </td>
            <td>
                <div class="label">{{ __('Property') }}</div>
                <div class="value">{{ $unit?->name ?? '—' }}</div>
                @if ($unit?->property)
                    <div>{{ $unit->property->name }}</div>
                @endif
                <div style="margin-top: 8px;" class="label">{{ __('Issued / due') }}</div>
                <div>{{ $invoice->issued_on->format('j M Y') }} · {{ $invoice->due_on->format('j M Y') }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                @if ($invoice->period_start)
                    <th>{{ __('Period') }}</th>
                @endif
                <th class="right">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    @if ($invoice->period_start)
                        <td>{{ $invoice->period_start->format('j M Y') }} – {{ $invoice->period_end?->format('j M Y') }}</td>
                    @endif
                    <td class="right">{{ \App\Support\Money::format((float) $line->amount, $account->currency, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>{{ __('Total') }}</td>
            <td class="right">{{ \App\Support\Money::format((float) $invoice->total_amount, $account->currency, 2) }}</td>
        </tr>
        <tr>
            <td>{{ __('Paid') }}</td>
            <td class="right">{{ \App\Support\Money::format((float) $invoice->amount_paid, $account->currency, 2) }}</td>
        </tr>
        <tr class="grand">
            <td>{{ __('Balance') }}</td>
            <td class="right">{{ \App\Support\Money::format($invoice->balance(), $account->currency, 2) }}</td>
        </tr>
    </table>

    @if ($invoice->payments->whereNull('voided_at')->isNotEmpty())
        <table class="payments">
            <thead>
                <tr>
                    <th>{{ __('Receipt') }}</th>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Method') }}</th>
                    <th class="right">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->payments->whereNull('voided_at')->sortBy('id') as $payment)
                    <tr>
                        <td>{{ $payment->number }}</td>
                        <td>{{ $payment->paid_on->format('j M Y') }}</td>
                        <td>{{ $payment->method->label() }}</td>
                        <td class="right">{{ \App\Support\Money::format((float) $payment->amount, $account->currency, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($invoice->notes)
        <div class="notes">{{ $invoice->notes }}</div>
    @endif

    <div class="footer">
        {{ __('Generated :date · :account', ['date' => now()->format('j M Y'), 'account' => $account->name]) }}
    </div>
</body>
</html>
