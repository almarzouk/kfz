<?php

namespace App\Domain\Inspections\Support;

use Illuminate\Validation\ValidationException;

final class DamageCoordinateValidator
{
    /** @var list<string> */
    private const VIEWS = ['front', 'rear', 'left', 'right', 'top'];

    /** @var list<string> */
    private const SEVERITIES = ['minor', 'moderate', 'major'];

    /**
     * @return list<array{x: float, y: float, view: string, type: string, severity: string, media_id: string|null}>
     */
    public function validate(mixed $damages): array
    {
        if ($damages === null) {
            return [];
        }

        if (! is_array($damages)) {
            throw ValidationException::withMessages([
                'damages' => 'Schäden müssen als Liste übergeben werden.',
            ]);
        }

        $normalized = [];

        foreach ($damages as $index => $damage) {
            if (! is_array($damage)) {
                throw ValidationException::withMessages([
                    "damages.{$index}" => 'Schaden muss ein Objekt sein.',
                ]);
            }

            $x = $damage['x'] ?? null;
            $y = $damage['y'] ?? null;
            $view = $damage['view'] ?? null;
            $type = $damage['type'] ?? null;
            $severity = $damage['severity'] ?? null;

            if (! is_numeric($x) || $x < 0 || $x > 100) {
                throw ValidationException::withMessages([
                    "damages.{$index}.x" => 'X-Koordinate muss zwischen 0 und 100 liegen.',
                ]);
            }

            if (! is_numeric($y) || $y < 0 || $y > 100) {
                throw ValidationException::withMessages([
                    "damages.{$index}.y" => 'Y-Koordinate muss zwischen 0 und 100 liegen.',
                ]);
            }

            if (! is_string($view) || ! in_array($view, self::VIEWS, true)) {
                throw ValidationException::withMessages([
                    "damages.{$index}.view" => 'Ungültige Ansicht.',
                ]);
            }

            if (! is_string($type) || trim($type) === '') {
                throw ValidationException::withMessages([
                    "damages.{$index}.type" => 'Schadenstyp ist erforderlich.',
                ]);
            }

            if (! is_string($severity) || ! in_array($severity, self::SEVERITIES, true)) {
                throw ValidationException::withMessages([
                    "damages.{$index}.severity" => 'Ungültiger Schweregrad.',
                ]);
            }

            $mediaId = $damage['media_id'] ?? null;

            $normalized[] = [
                'x' => round((float) $x, 2),
                'y' => round((float) $y, 2),
                'view' => $view,
                'type' => trim($type),
                'severity' => $severity,
                'media_id' => is_string($mediaId) && $mediaId !== '' ? $mediaId : null,
            ];
        }

        return $normalized;
    }
}
