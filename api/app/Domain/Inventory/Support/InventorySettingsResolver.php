<?php

namespace App\Domain\Inventory\Support;

use App\Models\Company;

final class InventorySettingsResolver
{
    /** @return array{allow_negative_stock: bool, markup_matrix: list<array{max_cents: int|null, percent: int}>} */
    public function forCompany(Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $inventory = is_array($settings['inventory'] ?? null) ? $settings['inventory'] : [];

        return [
            'allow_negative_stock' => (bool) ($inventory['allow_negative_stock'] ?? false),
            'markup_matrix' => is_array($inventory['markup_matrix'] ?? null)
                ? $inventory['markup_matrix']
                : [
                    ['max_cents' => 1000, 'percent' => 100],
                    ['max_cents' => 10000, 'percent' => 60],
                    ['max_cents' => null, 'percent' => 40],
                ],
        ];
    }
}
