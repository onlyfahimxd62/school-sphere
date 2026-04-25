<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use RuntimeException;

class TenantMissingException extends RuntimeException
{
    public function __construct(string $message = 'No tenant resolved for the current request.')
    {
        parent::__construct($message, 412);
    }
}
