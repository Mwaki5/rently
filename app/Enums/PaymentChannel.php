<?php

namespace App\Enums;

enum PaymentChannel: string
{
    case Manual = 'manual';
    case Mpesa = 'mpesa';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Recorded manually',
            self::Mpesa => 'M-Pesa',
            self::Bank => 'Bank',
        };
    }

    /**
     * Whether the channel is collected through a provider integration.
     */
    public function isAutomated(): bool
    {
        return $this !== self::Manual;
    }
}
