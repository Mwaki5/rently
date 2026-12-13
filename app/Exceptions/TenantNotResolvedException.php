<?php

namespace App\Exceptions;

use RuntimeException;

class TenantNotResolvedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(
            'No account context has been resolved. Use Tenancy::runFor() outside an authenticated request.'
        );
    }
}
