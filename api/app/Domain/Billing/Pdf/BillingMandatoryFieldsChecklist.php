<?php

namespace App\Domain\Billing\Pdf;

final class BillingMandatoryFieldsChecklist
{
    /** @return list<string> */
    public static function requiredMarkers(): array
    {
        return [
            'Rechnungsdatum',
            'Leistungsdatum',
            'Steuernummer',
            'Positionen',
            'Gesamtbetrag',
        ];
    }

    /** @return array{passed: bool, missing: list<string>} */
    public static function verifyHtml(string $html, bool $kleinunternehmer = false): array
    {
        $required = self::requiredMarkers();

        if (! $kleinunternehmer) {
            $required[] = 'USt';
        } else {
            $required[] = '§ 19 UStG';
        }

        $missing = [];

        foreach ($required as $marker) {
            if (! str_contains($html, $marker)) {
                $missing[] = $marker;
            }
        }

        return [
            'passed' => $missing === [],
            'missing' => $missing,
        ];
    }

    /** @return list<string> */
    public static function extractSearchableText(string $pdfBytes): string
    {
        if (preg_match_all('/\(([^\)\\\\]+(?:\\\\.[^\)\\\\]*)*)\)/s', $pdfBytes, $matches)) {
            return html_entity_decode(strip_tags(str_replace('\\', '', implode(' ', $matches[1]))));
        }

        return $pdfBytes;
    }

    /** @return array{passed: bool, missing: list<string>} */
    public static function verifyPdf(string $pdfBytes, bool $kleinunternehmer = false): array
    {
        return self::verifyHtml(self::extractSearchableText($pdfBytes), $kleinunternehmer);
    }
}
