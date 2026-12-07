<?php

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Support\InventorySettingsResolver;
use App\Models\Company;
use App\Models\Part;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class RecordStockMovement
{
    public function __construct(
        private readonly InventorySettingsResolver $settings,
        private readonly CheckStockMinimumAlert $minimumAlert,
    ) {}

    /**
     * @param array{
     *     part_id: string,
     *     location_id: string,
     *     type: string,
     *     qty: float|int|string,
     *     work_order_item_id?: string|null,
     *     reference?: string|null,
     *     unit_cost_cents?: int|null,
     *     note?: string|null
     * } $payload
     */
    public function execute(Company $company, array $payload, ?User $actor = null): StockMovement
    {
        return DB::transaction(function () use ($company, $payload, $actor): StockMovement {
            $part = Part::query()->lockForUpdate()->findOrFail($payload['part_id']);
            $qty = (float) $payload['qty'];

            $level = StockLevel::query()
                ->lockForUpdate()
                ->firstOrCreate(
                    [
                        'part_id' => $part->id,
                        'location_id' => $payload['location_id'],
                    ],
                    ['qty' => 0],
                );

            $newQty = (float) $level->qty + $qty;
            $allowNegative = $this->settings->forCompany($company)['allow_negative_stock'];

            if ($newQty < 0 && ! $allowNegative) {
                throw new ConflictHttpException('Nicht genügend Bestand für diese Entnahme.');
            }

            $movement = StockMovement::query()->create([
                'part_id' => $part->id,
                'location_id' => $payload['location_id'],
                'type' => $payload['type'],
                'qty' => $qty,
                'work_order_item_id' => $payload['work_order_item_id'] ?? null,
                'reference' => $payload['reference'] ?? null,
                'unit_cost_cents' => $payload['unit_cost_cents'] ?? null,
                'user_id' => $actor?->id,
                'note' => $payload['note'] ?? null,
            ]);

            $level->update(['qty' => $newQty]);

            $this->minimumAlert->evaluate($part->fresh());

            return $movement->fresh(['part', 'location']);
        });
    }
}
