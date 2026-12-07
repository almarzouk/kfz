<?php

namespace App\Domain\People\States;

enum TimeEntrySource: string
{
    case Mobile = 'mobile';
    case Kiosk = 'kiosk';
    case Manual = 'manual';
    case Auto = 'auto';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(
            static fn (self $source): string => $source->value,
            self::cases(),
        );
    }
}
