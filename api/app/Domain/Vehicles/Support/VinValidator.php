<?php

namespace App\Domain\Vehicles\Support;

final class VinValidator
{
    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2];

    private const TRANSLITERATION = [
        'A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7, 'H' => 8,
        'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5, 'P' => 7, 'R' => 9,
        'S' => 2, 'T' => 3, 'U' => 4, 'V' => 5, 'W' => 6, 'X' => 7, 'Y' => 8, 'Z' => 9,
        '0' => 0, '1' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5, '6' => 6, '7' => 7, '8' => 8, '9' => 9,
    ];

    public function isValid(?string $vin): bool
    {
        if ($vin === null || $vin === '') {
            return true;
        }

        $normalized = strtoupper(trim($vin));

        if (strlen($normalized) !== 17) {
            return false;
        }

        if (preg_match('/[IOQ]/', $normalized) === 1) {
            return false;
        }

        $sum = 0;

        for ($i = 0; $i < 17; $i++) {
            $char = $normalized[$i];
            $value = self::TRANSLITERATION[$char] ?? null;

            if ($value === null) {
                return false;
            }

            $sum += $value * self::WEIGHTS[$i];
        }

        $remainder = $sum % 11;
        $expected = $remainder === 10 ? 'X' : (string) $remainder;

        return $normalized[8] === $expected;
    }
}
