<?php

namespace App\Support;

final class TrustedProxies
{
    /**
     * Normalise the configured trusted proxies for Laravel's TrustProxies middleware.
     *
     * @return array<int, string>|string|null
     */
    public static function resolve(?string $value): array|string|null
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if ($value === '*') {
            return '*';
        }

        $proxies = array_values(array_filter(
            array_map('trim', explode(',', $value)),
            fn (string $proxy): bool => $proxy !== '',
        ));

        return $proxies === [] ? null : $proxies;
    }
}
