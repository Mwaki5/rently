<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Deposit = 'deposit';
    case Rent = 'rent';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Security deposit',
            self::Rent => 'Rent',
        };
    }
}
