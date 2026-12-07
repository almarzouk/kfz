<?php

namespace App\Domain\Scheduling\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class AppointmentConflictException extends ConflictHttpException
{
    public static function overlapping(): self
    {
        return new self('Die Ressource ist in diesem Zeitraum bereits belegt.');
    }
}
