<?php

namespace App\Domain\Inventory\Support;

use App\Models\Company;

final class MarkupCalculator
{
    public function __construct(private readonly InventorySettingsResolver $settings) {}

    public function salePriceFromPurchase(Company $company, int $purchasePriceCents): int
    {
        $matrix = $this->settings->forCompany($company)['markup_matrix'];

        foreach ($matrix as $band) {
            $max = $band['max_cents'] ?? null;
            $percent = (int) ($band['percent'] ?? 0);

            if ($max === null || $purchasePriceCents <= $max) {
                return (int) round($purchasePriceCents * (1 + $percent / 100));
            }
        }

        return $purchasePriceCents;
    }
}
