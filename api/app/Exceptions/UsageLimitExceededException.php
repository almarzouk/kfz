<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class UsageLimitExceededException extends HttpException
{
    public function __construct(
        public readonly string $metric,
        public readonly int $limit,
        public readonly int $usage,
        string $message = 'Plan limit reached.',
    ) {
        parent::__construct(402, $message);
    }
}
