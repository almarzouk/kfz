<?php

namespace App\Http\Controllers;

use App\Domain\Inventory\Actions\RecordGoodsIn;
use App\Domain\Inventory\Actions\RecordStockMovement;
use App\Domain\Inventory\Actions\ResolvePartScan;
use App\Domain\Inventory\Queries\PurchaseSuggestionQuery;
use App\Http\Resources\Inventory\PartResource;
use App\Models\Company;
use App\Models\Part;
use App\Models\StockMovement;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InventoryOperationsController extends Controller
{
    public function scan(string $code, ResolvePartScan $resolver): PartResource|JsonResponse
    {
        $this->authorize('inventory.view');

        $part = $resolver->byCode($code);

        if ($part === null) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Teil nicht gefunden',
                'status' => 404,
                'detail' => 'Kein Artikel für diesen Scan-Code gefunden.',
            ], 404);
        }

        return new PartResource($part->load(['supplier', 'defaultLocation']));
    }

    public function goodsIn(Request $request, RecordGoodsIn $recordGoodsIn): JsonResponse
    {
        $this->authorize('inventory.purchase');

        $validated = $request->validate([
            'part_id' => ['required', 'uuid', 'exists:parts,id'],
            'location_id' => ['required', 'uuid', 'exists:stock_locations,id'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'unit_cost_cents' => ['nullable', 'integer', 'min:0'],
            'update_purchase_price' => ['sometimes', 'boolean'],
            'reference' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $company = Company::query()->findOrFail(auth()->user()->company_id);
        $result = $recordGoodsIn->execute($company, $validated, auth()->user());

        return response()->json(['data' => [
            'movement_id' => $result['movement']->id,
            'part' => new PartResource($result['part']),
        ]], 201);
    }

    public function consume(Request $request, RecordStockMovement $recordStockMovement): JsonResponse
    {
        $this->authorize('inventory.consume');

        $validated = $request->validate([
            'part_id' => ['required', 'uuid', 'exists:parts,id'],
            'location_id' => ['required', 'uuid', 'exists:stock_locations,id'],
            'work_order_id' => ['required', 'uuid', 'exists:work_orders,id'],
            'qty' => ['required', 'numeric', 'gt:0'],
        ]);

        $company = Company::query()->findOrFail(auth()->user()->company_id);
        $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);

        $item = WorkOrderItem::query()->create([
            'work_order_id' => $workOrder->id,
            'position' => (int) $workOrder->items()->max('position') + 1,
            'type' => WorkOrderItem::TYPE_PART,
            'part_id' => $validated['part_id'],
            'title' => Part::query()->findOrFail($validated['part_id'])->name,
            'qty' => $validated['qty'],
            'unit' => 'Stk',
            'unit_price_cents' => Part::query()->findOrFail($validated['part_id'])->sale_price_cents ?? 0,
            'vat_rate' => 19,
            'discount_percent' => 0,
            'approval_status' => WorkOrderItem::APPROVAL_NOT_REQUIRED,
        ]);

        $movement = $recordStockMovement->execute($company, [
            'part_id' => $validated['part_id'],
            'location_id' => $validated['location_id'],
            'type' => StockMovement::TYPE_CONSUMPTION,
            'qty' => -1 * abs((float) $validated['qty']),
            'work_order_item_id' => $item->id,
            'reference' => $workOrder->number,
            'note' => 'Scan-Entnahme',
        ], auth()->user());

        return response()->json(['data' => ['movement_id' => $movement->id, 'item_id' => $item->id]], 201);
    }

    public function purchaseSuggestions(PurchaseSuggestionQuery $query): JsonResponse
    {
        $this->authorize('inventory.purchase');

        return response()->json(['data' => $query->groupedBySupplier()]);
    }
}
