<?php

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Support\MarkupCalculator;
use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\User;

final class RecordGoodsIn
{
    public function __construct(
        private readonly RecordStockMovement $recordStockMovement,
        private readonly MarkupCalculator $markupCalculator,
    ) {}

    /**
     * @param array{
     *     part_id: string,
     *     location_id: string,
     *     qty: float|int|string,
     *     unit_cost_cents?: int|null,
     *     update_purchase_price?: bool,
     *     reference?: string|null,
     *     note?: string|null
     * } $payload
     */
    public function execute(Company $company, array $payload, ?User $actor = null): array
    {
        $part = Part::query()->findOrFail($payload['part_id']);

        if (($payload['update_purchase_price'] ?? false) && isset($payload['unit_cost_cents'])) {
            $purchase = (int) $payload['unit_cost_cents'];
            $part->update([
                'purchase_price_cents' => $purchase,
                'sale_price_cents' => $this->markupCalculator->salePriceFromPurchase($company, $purchase),
            ]);
        }

        $movement = $this->recordStockMovement->execute($company, [
            'part_id' => $payload['part_id'],
            'location_id' => $payload['location_id'],
            'type' => StockMovement::TYPE_GOODS_IN,
            'qty' => abs((float) $payload['qty']),
            'unit_cost_cents' => $payload['unit_cost_cents'] ?? null,
            'reference' => $payload['reference'] ?? null,
            'note' => $payload['note'] ?? null,
        ], $actor);

        return [
            'movement' => $movement,
            'part' => $part->fresh(),
        ];
    }
}
