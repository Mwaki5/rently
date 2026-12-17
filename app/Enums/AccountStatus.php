<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Active = 'active';
    case Pending = 'pending';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Pending => 'Pending approval',
            self::Suspended => 'Suspended',
        };
    }

    /**
     * Explain why an owner cannot sign in while the account has this status.
     */
    public function signInErrorMessage(): ?string
    {
        return match ($this) {
            self::Active => null,
            self::Pending => 'Your account is awaiting approval by a platform administrator.',
            self::Suspended => 'Your account has been suspended. Contact support.',
        };
    }
}
