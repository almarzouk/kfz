<?php

namespace App\Support\Observability;

use RuntimeException;

final class ProductionChannelMisconfigured extends RuntimeException
{
    public function __construct(public readonly string $label, public readonly string $configKey)
    {
        parent::__construct("Production channel [{$label}] is misconfigured ({$configKey}).");
    }
}
