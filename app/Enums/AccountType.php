<?php

namespace App\Enums;

enum AccountType: string
{
    case Individual = 'individual';
    case Organisation = 'organisation';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::Organisation => 'Organisation',
        };
    }
}
