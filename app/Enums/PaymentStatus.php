<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Settled = 'settled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Settled => 'Settled',
            self::Failed => 'Failed',
        };
    }

    /**
     * Whether the payment still awaits confirmation from a provider.
     */
    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    public function isSettled(): bool
    {
        return $this === self::Settled;
    }

    public function isFailed(): bool
    {
        return $this === self::Failed;
    }
}
