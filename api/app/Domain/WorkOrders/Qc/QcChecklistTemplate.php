<?php

namespace App\Domain\WorkOrders\Qc;

final class QcChecklistTemplate
{
    /** @return list<string> */
    public static function defaultTitles(): array
    {
        return [
            'Probefahrt durchgeführt',
            'Flüssigkeitsstände geprüft',
            'Fehlerspeicher gelöscht',
            'Radschrauben angezogen (120 Nm)',
            'Arbeitsbereich gereinigt',
        ];
    }
}
