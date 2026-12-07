<?php

namespace App\Domain\Messaging;

final class OpeningHoursFormatter
{
    /** @var array<string, string> */
    private const DAY_LABELS = [
        'mon' => 'Mo',
        'tue' => 'Di',
        'wed' => 'Mi',
        'thu' => 'Do',
        'fri' => 'Fr',
        'sat' => 'Sa',
        'sun' => 'So',
    ];

    /**
     * @param  array<string, array{0: string, 1: string}|null>  $openingHours
     */
    public function format(array $openingHours): string
    {
        $parts = [];

        foreach (self::DAY_LABELS as $key => $label) {
            $slot = $openingHours[$key] ?? null;

            if (! is_array($slot) || count($slot) < 2) {
                $parts[] = "{$label} geschlossen";

                continue;
            }

            $parts[] = "{$label} {$slot[0]}–{$slot[1]} Uhr";
        }

        return implode(', ', $parts);
    }
}
