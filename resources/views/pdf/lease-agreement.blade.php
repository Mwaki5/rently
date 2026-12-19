<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Tenancy agreement') }} - {{ $tenant?->name ?? __('Lease') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 36px 40px;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.55;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 14px;
            margin-bottom: 22px;
        }

        .header td { vertical-align: top; }

        .logo { max-height: 46px; max-width: 150px; margin-bottom: 6px; }

        .brand { font-size: 18px; font-weight: bold; color: #4f46e5; }

        .muted { color: #6b7280; font-size: 9.5px; }

        .doc-title {
            text-align: right;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #111827;
        }

        .doc-number { text-align: right; font-size: 11px; color: #4b5563; margin-top: 2px; }

        h2 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #4f46e5;
            margin: 20px 0 8px;
        }

        table.parties { width: 100%; margin-bottom: 6px; }

        table.parties td { vertical-align: top; width: 50%; padding-right: 16px; }

        .label { font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.8px; color: #6b7280; }

        .value { font-size: 12px; font-weight: bold; color: #111827; margin-bottom: 2px; }

        table.terms { width: 100%; border-collapse: collapse; margin-top: 6px; }

        table.terms td {
            padding: 7px 9px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10.5px;
            vertical-align: top;
        }

        table.terms td.label-cell { color: #6b7280; width: 34%; }

        table.terms td.value-cell { font-weight: bold; color: #111827; }

        .clause { margin-top: 8px; font-size: 10.5px; color: #374151; }

        .notes {
            margin-top: 14px;
            padding: 10px 12px;
            background: #f9fafb;
            border-left: 3px solid #d1d5db;
            font-size: 10px;
            color: #4b5563;
        }

        table.signatures { width: 100%; margin-top: 34px; border-collapse: collapse; }

        table.signatures td { width: 50%; vertical-align: bottom; padding-right: 24px; }

        .signature-line { border-top: 1px solid #9ca3af; margin-top: 34px; padding-top: 4px; font-size: 9.5px; color: #6b7280; }

        .footer {
            margin-top: 30px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    @php
        $logo = $account->logoDataUri();
        $contactLines = $account->documentContactLines();
        $property = $unit?->property;
        $propertyAddress = collect([$property?->address_line, $property?->city, $property?->region])->filter()->implode(', ');
    @endphp

    <table class="header">
        <tr>
            <td>
                @if ($logo)
                    <img src="{{ $logo }}" alt="" class="logo">
                @endif
                <div class="brand">{{ $account->name }}</div>
                <div class="muted">{{ __('Landlord') }}</div>
                @foreach ($contactLines as $line)
                    <div class="muted">{{ $line }}</div>
                @endforeach
            </td>
            <td>
                <div class="doc-title">{{ __('Tenancy agreement') }}</div>
                <div class="doc-number">{{ __('Lease #:id', ['id' => $lease->id]) }}</div>
                <div class="doc-number">{{ __('Generated :date', ['date' => now()->format('j M Y')]) }}</div>
            </td>
        </tr>
    </table>

    <h2>{{ __('Parties') }}</h2>
    <table class="parties">
        <tr>
            <td>
                <div class="label">{{ __('Landlord') }}</div>
                <div class="value">{{ $account->name }}</div>
                @foreach ($contactLines as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </td>
            <td>
                <div class="label">{{ __('Tenant') }}</div>
                <div class="value">{{ $tenant?->name ?? '—' }}</div>
                @if ($tenant?->phone)
                    <div>{{ $tenant->phone }}</div>
                @endif
                @if ($tenant?->email)
                    <div>{{ $tenant->email }}</div>
                @endif
                @if ($tenant?->id_number)
                    <div>{{ __('ID number') }}: {{ $tenant->id_number }}</div>
                @endif
                @if ($tenant?->next_of_kin_name || $tenant?->next_of_kin_phone)
                    <div>
                        {{ __('Next of kin') }}:
                        {{ collect([$tenant->next_of_kin_name, $tenant->next_of_kin_phone])->filter()->implode(' · ') }}
                    </div>
                @endif
            </td>
        </tr>
    </table>

    <h2>{{ __('Premises') }}</h2>
    <table class="terms">
        <tr>
            <td class="label-cell">{{ __('Unit') }}</td>
            <td class="value-cell">
                {{ $unit?->name ?? '—' }}
                @if ($unit?->unitType)
                    <span class="muted"> · {{ $unit->unitType->name }}</span>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Property') }}</td>
            <td class="value-cell">{{ $property?->name ?? '—' }}</td>
        </tr>
        @if ($propertyAddress !== '')
            <tr>
                <td class="label-cell">{{ __('Address') }}</td>
                <td class="value-cell">{{ $propertyAddress }}</td>
            </tr>
        @endif
    </table>

    <h2>{{ __('Terms') }}</h2>
    <table class="terms">
        <tr>
            <td class="label-cell">{{ __('Start date') }}</td>
            <td class="value-cell">{{ $lease->starts_on?->format('j M Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('End date') }}</td>
            <td class="value-cell">
                @if ($lease->ended_on)
                    {{ $lease->ended_on->format('j M Y') }} ({{ __('ended') }})
                @elseif ($lease->ends_on)
                    {{ $lease->ends_on->format('j M Y') }}
                @else
                    {{ __('Month to month') }}
                @endif
            </td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Monthly rent') }}</td>
            <td class="value-cell">{{ \App\Support\Money::format((float) $lease->monthly_rent, $account->currency, 2) }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Security deposit') }}</td>
            <td class="value-cell">{{ \App\Support\Money::format((float) $lease->deposit_amount, $account->currency, 2) }}</td>
        </tr>
        <tr>
            <td class="label-cell">{{ __('Status') }}</td>
            <td class="value-cell">{{ $lease->status->label() }}</td>
        </tr>
    </table>

    <p class="clause">
        {{ __('The tenant agrees to pay the monthly rent on or before the due date and to keep the premises in good condition. The security deposit may be applied towards unpaid rent or the cost of repairing damage beyond fair wear and tear, and any remaining balance is refundable when the tenancy ends.') }}
    </p>

    @if ($lease->notes)
        <div class="notes">
            <strong>{{ __('Lease notes') }}:</strong> {{ $lease->notes }}
        </div>
    @endif

    <table class="signatures">
        <tr>
            <td>
                <div class="signature-line">{{ __('Landlord / authorised agent') }}</div>
            </td>
            <td>
                <div class="signature-line">{{ __('Tenant') }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        {{ __('Generated :date · :account', ['date' => now()->format('j M Y'), 'account' => $account->name]) }}
    </div>
</body>
</html>
