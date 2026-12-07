<?php

namespace App\Domain\People\States;

enum TimeEntryKind: string
{
    case Attendance = 'attendance';
    case Break = 'break';
    case Work = 'work';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(
            static fn (self $kind): string => $kind->value,
            self::cases(),
        );
    }
}
