<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class FeatureDisabledException extends HttpException
{
    public function __construct(public readonly string $feature)
    {
        parent::__construct(
            403,
            "Feature [{$feature}] is not enabled for this tenant.",
        );
    }
}
