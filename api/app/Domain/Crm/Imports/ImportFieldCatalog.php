<?php

namespace App\Domain\Crm\Imports;

final class ImportFieldCatalog
{
    /** @return list<string> */
    public static function fields(): array
    {
        return [
            'external_id',
            'type',
            'first_name',
            'last_name',
            'company_name',
            'email',
            'phone',
            'mobile',
            'consent_sms',
            'vehicle_plate',
            'vehicle_brand',
            'vehicle_model',
            'vehicle_vin',
        ];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, string|null>
     */
    public static function suggestMapping(array $headers): array
    {
        $aliases = [
            'external_id' => ['external_id', 'kundennummer', 'kunden_nr', 'id', 'referenz'],
            'type' => ['type', 'typ', 'kundentyp'],
            'first_name' => ['first_name', 'vorname'],
            'last_name' => ['last_name', 'nachname', 'name'],
            'company_name' => ['company_name', 'firma', 'firmenname', 'unternehmen'],
            'email' => ['email', 'e-mail', 'mail'],
            'phone' => ['phone', 'telefon', 'tel'],
            'mobile' => ['mobile', 'mobil', 'handy'],
            'consent_sms' => ['consent_sms', 'sms_einwilligung', 'sms_consent', 'sms_ok'],
            'vehicle_plate' => ['vehicle_plate', 'kennzeichen', 'plate', 'kz'],
            'vehicle_brand' => ['vehicle_brand', 'marke', 'brand'],
            'vehicle_model' => ['vehicle_model', 'modell', 'model'],
            'vehicle_vin' => ['vehicle_vin', 'vin', 'fin'],
        ];

        $normalizedHeaders = collect($headers)
            ->mapWithKeys(fn (string $header): array => [
                self::normalizeHeader($header) => $header,
            ])
            ->all();

        $mapping = [];

        foreach (self::fields() as $field) {
            $mapping[$field] = null;

            foreach ($aliases[$field] as $alias) {
                if (isset($normalizedHeaders[$alias])) {
                    $mapping[$field] = $normalizedHeaders[$alias];
                    break;
                }
            }
        }

        return $mapping;
    }

    public static function normalizeHeader(string $header): string
    {
        $normalized = strtolower(trim($header));
        $normalized = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $normalized);
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? $normalized;

        return trim($normalized, '_');
    }
}
