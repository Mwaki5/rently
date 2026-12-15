<?php

namespace App\Enums;

enum UnitType: string
{
    case Single = 'Single room';
    case Shop = 'Shop';
    case BedSitter = 'Bed Sitter';
    case OneBDR = '1 Bed Room';
    case TwoBDR = '2 Bed Room';
    case ThreeBDR = '3 Bed Room';
    case FourBDR = '4 Bed Room';
    case Other = 'Other';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Single Room',
            self::Shop => 'Shop',
            self::BedSitter => 'Bed Sitter',
            self::OneBDR => '1 Bed Room',
            self::TwoBDR => '2 Bed Room',
            self::ThreeBDR => '3 Bed Room',
            self::FourBDR => '4 Bed Room',
            self::Other => 'Other',
        };
    }
}
