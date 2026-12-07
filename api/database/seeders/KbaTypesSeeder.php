<?php

namespace Database\Seeders;

use App\Models\KbaType;
use Illuminate\Database\Seeder;

/**
 * Seeded HSN+TSN examples for autofill demos.
 * Full type catalogs (DAT/KBA) are paid — manufacturer brand comes from KbaManufacturers.
 */
final class KbaTypesSeeder extends Seeder
{
    /** @var list<array<string, mixed>> */
    private const TYPES = [
        [
            'hsn' => '0603',
            'tsn' => 'BJM',
            'brand' => 'Volkswagen',
            'model' => 'Golf VII',
            'variant' => '1.6 TDI',
            'fuel_type' => 'diesel',
            'power_kw' => 81,
            'engine_code' => 'CXXB',
        ],
        [
            'hsn' => '0588',
            'tsn' => 'AHT',
            'brand' => 'BMW',
            'model' => '320d',
            'variant' => 'Touring',
            'fuel_type' => 'diesel',
            'power_kw' => 140,
            'engine_code' => 'B47',
        ],
        [
            'hsn' => '1313',
            'tsn' => 'AAA',
            'brand' => 'Mercedes-Benz',
            'model' => 'C 220 d',
            'variant' => 'T-Modell',
            'fuel_type' => 'diesel',
            'power_kw' => 120,
            'engine_code' => 'OM654',
        ],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $type) {
            KbaType::query()->updateOrCreate(
                ['hsn' => $type['hsn'], 'tsn' => $type['tsn']],
                $type,
            );
        }
    }
}
