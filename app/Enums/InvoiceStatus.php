<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Issued = 'issued';
    case Partial = 'partial';
    case Paid = 'paid';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Issued => 'Unpaid',
            self::Partial => 'Part paid',
            self::Paid => 'Paid',
            self::Void => 'Void',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Issued || $this === self::Partial;
    }
}
