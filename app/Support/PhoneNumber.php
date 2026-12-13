<?php

namespace App\Support;

final class PhoneNumber
{
    /**
     * Normalize a phone number to an optional leading plus sign followed by digits.
     *
     * This deliberately does not attempt country-specific parsing. Users must
     * sign in with the same normalized value they registered with.
     */
    public static function normalize(?string $phone): string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return '';
        }

        $hasPlus = str_starts_with($phone, '+') || str_starts_with($phone, '00');

        if (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return $hasPlus && $digits !== '' ? '+'.$digits : $digits;
    }

    public static function isValid(string $phone): bool
    {
        return preg_match('/^\+?[0-9]{7,15}$/', $phone) === 1;
    }
}
