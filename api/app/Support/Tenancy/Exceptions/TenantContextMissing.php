<?php

namespace App\Support\Tenancy\Exceptions;

use RuntimeException;

class TenantContextMissing extends RuntimeException
{
    public static function forModel(string $modelClass): self
    {
        return new self("Tenant context is required to persist {$modelClass}.");
    }

    public static function forCurrentTenant(): self
    {
        return new self('Tenant context is not set.');
    }
}
