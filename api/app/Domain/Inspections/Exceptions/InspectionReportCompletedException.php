<?php

namespace App\Domain\Inspections\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class InspectionReportCompletedException extends ConflictHttpException
{
    public static function cannotModify(): self
    {
        return new self('Abgeschlossene Annahmeprotokolle können nicht mehr bearbeitet werden.');
    }

    public static function alreadyCompleted(): self
    {
        return new self('Dieses Annahmeprotokoll wurde bereits abgeschlossen.');
    }
}
