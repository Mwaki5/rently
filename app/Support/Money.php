<?php

namespace App\Support;

final class Money
{
    /**
     * Symbols for the currencies this app is likely to bill in.
     *
     * @var array<string, string>
     */
    private const SYMBOLS = [
        'KES' => 'Ksh',
        'TZS' => 'TSh',
        'UGX' => 'USh',
        'NGN' => '₦',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'ZAR' => 'R',
    ];

    /**
     * Format an amount for display without relying on the intl extension.
     *
     * Laravel's Number::currency() requires intl, which is not installed on
     * every host. Invoices only ever need one grouping style, so a plain
     * number_format() produces the same output on every server.
     */
    public static function format(mixed $amount, ?string $currency = 'KES', ?int $precision = 2): string
    {
        $precision = max(0, min(4, $precision ?? 2));
        $code = strtoupper(trim((string) $currency)) ?: 'KES';

        $value = round((float) $amount, $precision);
        $symbol = self::SYMBOLS[$code] ?? $code;

        return ($value < 0 ? '-' : '')
            .$symbol.' '
            .number_format(abs($value), $precision, '.', ',');
    }
}
