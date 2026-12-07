<?php

namespace App\Domain\Scheduling\States;

enum AppointmentStatus: string
{
    case Angefragt = 'angefragt';
    case Geplant = 'geplant';
    case Bestaetigt = 'bestaetigt';
    case Erschienen = 'erschienen';
    case NoShow = 'no_show';
    case Storniert = 'storniert';

    public function label(): string
    {
        return match ($this) {
            self::Angefragt => 'Anfrage',
            self::Geplant => 'Geplant',
            self::Bestaetigt => 'Bestätigt',
            self::Erschienen => 'Erschienen',
            self::NoShow => 'Nicht erschienen',
            self::Storniert => 'Storniert',
        };
    }

    /** @return list<string> */
    public static function blockingStatuses(): array
    {
        return [
            self::Angefragt->value,
            self::Geplant->value,
            self::Bestaetigt->value,
            self::Erschienen->value,
        ];
    }

    /** @return list<string> */
    public static function missedCandidates(): array
    {
        return [
            self::Angefragt->value,
            self::Geplant->value,
            self::Bestaetigt->value,
        ];
    }
}
