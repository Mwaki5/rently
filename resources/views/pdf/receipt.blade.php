<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->number }}</title>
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
            border-bottom: 2px solid #059669;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .header td { vertical-align: top; }

        .logo { max-height: 46px; max-width: 150px; margin-bottom: 6px; }

        .brand { font-size: 20px; font-weight: bold; color: #059669; }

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

        .amount-box {
            margin: 28px 0;
            padding: 20px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            text-align: center;
        }

        .amount-box .label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #047857;
        }

        .amount-box .amount {
            font-size: 28px;
            font-weight: bold;
            color: #065f46;
            margin-top: 4px;
        }

        table.meta { width: 100%; border-collapse: collapse; }

        table.meta td {
            padding: 8px 0;
            border-bottom: 1px solid #f3f4f6;
            font-size: 12px;
        }

        table.meta td.label-cell { color: #6b7280; width: 40%; }

        table.meta td.value-cell { text-align: right; font-weight: bold; color: #111827; }

        .footer {
            margin-top: 32px;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
        }

        .voided {
            margin-top: 20px;
            padding: 10px 12px;
            background: #fef2f2;
            border-left: 3px solid #dc2626;
            color: #991b1b;
            font-size: 11px;
        }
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
                <div class="muted">{{ __('Payment receipt') }}</div>
                @foreach ($account->documentContactLines() as $line)
                    <div class="muted">{{ $line }}</div>
                @endforeach
            </td>
            <td>
                <div class="doc-title">{{ __('Receipt') }}</div>
                <div class="doc-number">{{ $payment->number }}</div>
            </td>
        </tr>
    </table>

    <div class="amount-box">
        <div class="label">{{ __('Amount received') }}</div>
        <div class="amount">{{ \App\Support\Money::format((float) $payment->amount, $account->currency, 2) }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label-cell">{{ __('Received from') }}</td>
            <td class="value-cell">{{ $tenant?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Invoice') }}</td>
            <td class="value-cell">{{ $invoice->number }} ({{ $invoice->type->label() }})</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Payment date') }}</td>
            <td class="value-cell">{{ $payment->paid_on->format('j M Y') }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Method') }}</td>
            <td class="value-cell">{{ $payment->method->label() }}</td>
        </tr>
        @if ($payment->reference)
            <tr>
                <td class="label-cell">{{ __('Reference') }}</td>
                <td class="value-cell">{{ $payment->reference }}</td>
            </tr>
        @endif
        <tr>
            <td class="label-cell">{{ __('Invoice total') }}</td>
            <td class="value-cell">{{ \App\Support\Money::format((float) $invoice->total_amount, $account->currency, 2) }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Invoice balance') }}</td>
            <td class="value-cell">{{ \App\Support\Money::format($invoice->balance(), $account->currency, 2) }}</td>
        </tr>
    </table>

    @if ($payment->isVoided())
        <div class="voided">
            {{ __('This payment was voided :date.', ['date' => $payment->voided_at?->format('j M Y')]) }}
            @if ($payment->void_reason)
                {{ $payment->void_reason }}
            @endif
        </div>
    @endif

    @if ($payment->notes)
        <p style="margin-top: 20px; font-size: 11px; color: #4b5563;">{{ $payment->notes }}</p>
    @endif

    <div class="footer">
        {{ __('Generated :date · :account', ['date' => now()->format('j M Y'), 'account' => $account->name]) }}
    </div>
</body>
</html>
