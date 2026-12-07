<?php

namespace App\Domain\Vehicles\Support;

/**
 * Public KBA manufacturer keys (HSN / Feld 2.1).
 * Brand only — not a substitute for the paid full type catalog (HSN+TSN).
 */
final class KbaManufacturers
{
    /**
     * HSN => brand. PHP stores numeric-string keys without a leading zero
     * (e.g. '1006') as integers, so keys are int|string; lookups by the
     * string HSN still resolve correctly.
     *
     * @return array<int|string, string>
     */
    public static function brandsByHsn(): array
    {
        return [
            '0005' => 'Audi',
            '0035' => 'Alpina',
            '0583' => 'Fiat',
            '0584' => 'Alfa Romeo',
            '0588' => 'BMW',
            '0600' => 'SEAT',
            '0603' => 'Volkswagen',
            '0710' => 'Ford',
            '1006' => 'Porsche',
            '1062' => 'Chrysler',
            '1078' => 'MAN',
            '1313' => 'Mercedes-Benz',
            '1326' => 'Peugeot',
            '1329' => 'Toyota',
            '1344' => 'Opel',
            '1349' => 'Renault',
            '1411' => 'Iveco',
            '1480' => 'Tesla',
            '1564' => 'Jeep',
            '1590' => 'Jaguar',
            '1844' => 'Mini',
            '2016' => 'Suzuki',
            '2131' => 'Honda',
            '2143' => 'Land Rover',
            '2222' => 'smart',
            '3000' => 'Citroën',
            '3003' => 'Peugeot',
            '3004' => 'DS',
            '4013' => 'Mitsubishi',
            '4014' => 'Hyundai',
            '4136' => 'Mazda',
            '5013' => 'Subaru',
            '7100' => 'Nissan',
            '7101' => 'Lexus',
            '7107' => 'Volvo',
            '7909' => 'Chevrolet',
            '8004' => 'Škoda',
            '8252' => 'Kia',
            '8253' => 'Hyundai',
            '8332' => 'Dacia',
        ];
    }

    public static function brandFor(string $hsn): ?string
    {
        return self::brandsByHsn()[$hsn] ?? null;
    }
}
