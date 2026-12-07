<?php

namespace App\Domain\WorkOrders\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class WorkOrderTransitionException extends ConflictHttpException
{
    public static function illegal(string $from, string $to): self
    {
        return new self("Statuswechsel von \"{$from}\" nach \"{$to}\" ist nicht erlaubt.");
    }
}
