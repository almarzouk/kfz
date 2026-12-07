<?php

namespace App\Domain\Inspections\States;

enum InspectionReportStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Completed => 'Abgeschlossen',
        };
    }
}
