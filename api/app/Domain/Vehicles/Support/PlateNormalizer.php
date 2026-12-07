<?php

namespace App\Domain\Vehicles\Support;

final class PlateNormalizer
{
    public function normalize(?string $plate): ?string
    {
        if ($plate === null || trim($plate) === '') {
            return null;
        }

        $upper = mb_strtoupper(trim($plate), 'UTF-8');
        $umlautMap = [
            'Ä' => 'AE',
            'Ö' => 'OE',
            'Ü' => 'UE',
            'ẞ' => 'SS',
        ];

        $upper = strtr($upper, $umlautMap);

        return str_replace([' ', '-'], '', $upper);
    }

    public function format(?string $plate): ?string
    {
        if ($plate === null || trim($plate) === '') {
            return null;
        }

        $trimmed = trim($plate);

        if (preg_match('/^([A-ZÄÖÜa-zäöüß]{1,3})\s*[-]?\s*([A-ZÄÖÜa-zäöüß]{1,2})\s+(\d{1,4}[EH]?)$/iu', $trimmed, $matches) === 1) {
            return mb_strtoupper(sprintf('%s-%s %s', $matches[1], $matches[2], $matches[3]), 'UTF-8');
        }

        $normalized = $this->normalize($plate);

        if ($normalized === null) {
            return null;
        }

        if (preg_match('/^([A-Z]{1,3})([A-Z]{2})(\d{1,4}[EH]?)$/', $normalized, $matches) === 1) {
            return sprintf('%s-%s %s', $matches[1], $matches[2], $matches[3]);
        }

        if (preg_match('/^([A-Z]{1,3})([A-Z])(\d{1,4}[EH]?)$/', $normalized, $matches) === 1) {
            return sprintf('%s-%s %s', $matches[1], $matches[2], $matches[3]);
        }

        return $normalized;
    }
}
