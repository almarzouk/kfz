<?php

use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\WorkOrderItem;

test('totals calculator rounds per line with mixed vat rates', function () {
    $calculator = new WorkOrderTotalsCalculator;

    $items = [
        makeCalcItem(qty: 2, unitPriceCents: 5000, vatRate: 19, discountPercent: 10),
        makeCalcItem(qty: 1, unitPriceCents: 10000, vatRate: 7, discountPercent: 0),
        makeCalcItem(type: WorkOrderItem::TYPE_TEXT, qty: 1, unitPriceCents: 99999, vatRate: 19),
    ];

    $totals = $calculator->calculate($items);

    expect($totals['net_cents'])->toBe(19000)
        ->and($totals['vat_cents'])->toBe(2410)
        ->and($totals['gross_cents'])->toBe(21410)
        ->and($totals['vat_breakdown'])->toHaveCount(2);
});

test('totals calculator handles discount and german rounding expectations', function () {
    $calculator = new WorkOrderTotalsCalculator;

    $item = makeCalcItem(qty: 1.5, unitPriceCents: 3333, vatRate: 19, discountPercent: 5);

    expect($calculator->lineNetCents($item))->toBe(4750)
        ->and($calculator->lineVatCents($item))->toBe(903)
        ->and($calculator->lineGrossCents($item))->toBe(5653);
});

function makeCalcItem(
    string $type = WorkOrderItem::TYPE_LABOR,
    float $qty = 1,
    int $unitPriceCents = 0,
    float $vatRate = 19,
    float $discountPercent = 0,
): WorkOrderItem {
    return new WorkOrderItem([
        'type' => $type,
        'qty' => $qty,
        'unit_price_cents' => $unitPriceCents,
        'vat_rate' => $vatRate,
        'discount_percent' => $discountPercent,
    ]);
}
