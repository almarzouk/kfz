<?php

namespace App\Domain\Vehicles\Support;

use App\Models\KbaType;

final class KbaLookup
{
    /** @return array<string, mixed>|null */
    public function lookup(?string $hsn, ?string $tsn = null): ?array
    {
        $normalizedHsn = $this->normalizeHsn($hsn);

        if ($normalizedHsn === null) {
            return null;
        }

        $normalizedTsn = $this->normalizeTsn($tsn);

        if ($normalizedTsn !== null) {
            $type = KbaType::query()
                ->where('hsn', $normalizedHsn)
                ->where('tsn', $normalizedTsn)
                ->first();

            if ($type !== null) {
                return [
                    'hsn' => $type->hsn,
                    'tsn' => $type->tsn,
                    'brand' => $type->brand,
                    'model' => $type->model,
                    'variant' => $type->variant,
                    'fuel_type' => $type->fuel_type,
                    'power_kw' => $type->power_kw,
                    'engine_code' => $type->engine_code,
                ];
            }
        }

        $brand = KbaManufacturers::brandFor($normalizedHsn);

        if ($brand === null) {
            return null;
        }

        return [
            'hsn' => $normalizedHsn,
            'tsn' => $normalizedTsn,
            'brand' => $brand,
            'model' => null,
            'variant' => null,
            'fuel_type' => null,
            'power_kw' => null,
            'engine_code' => null,
        ];
    }

    public function normalizeHsn(?string $hsn): ?string
    {
        if ($hsn === null || trim($hsn) === '') {
            return null;
        }

        return str_pad(strtoupper(trim($hsn)), 4, '0', STR_PAD_LEFT);
    }

    public function normalizeTsn(?string $tsn): ?string
    {
        if ($tsn === null || trim($tsn) === '') {
            return null;
        }

        return strtoupper(trim($tsn));
    }
}
