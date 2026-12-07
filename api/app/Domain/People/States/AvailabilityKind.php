<?php

namespace App\Domain\People\States;

enum AvailabilityKind: string
{
    case WeeklyPattern = 'weekly_pattern';
    case Vacation = 'vacation';
    case Sick = 'sick';
    case OtherAbsence = 'other_absence';

    public function label(): string
    {
        return match ($this) {
            self::WeeklyPattern => 'Wochenmuster',
            self::Vacation => 'Urlaub',
            self::Sick => 'Krank',
            self::OtherAbsence => 'Abwesenheit',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $kind): string => $kind->value, self::cases());
    }

    public function isAbsence(): bool
    {
        return $this !== self::WeeklyPattern;
    }
}
