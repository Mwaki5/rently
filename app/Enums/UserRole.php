<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Tenant = 'tenant';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Tenant => 'Tenant',
            self::SuperAdmin => 'Super admin',
        };
    }
}
