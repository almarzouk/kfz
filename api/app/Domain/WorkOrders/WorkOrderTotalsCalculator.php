<?php

namespace App\Domain\WorkOrders;

use App\Models\WorkOrderItem;
use Illuminate\Support\Collection;

final class WorkOrderTotalsCalculator
{
    /**
     * @param  Collection<int, WorkOrderItem>|iterable<WorkOrderItem>  $items
     * @return array{
     *     net_cents: int,
     *     vat_cents: int,
     *     gross_cents: int,
     *     vat_breakdown: list<array{rate: float, net_cents: int, vat_cents: int}>
     * }
     */
    public function calculate(iterable $items): array
    {
        $netTotal = 0;
        $vatTotal = 0;
        /** @var array<string, array{rate: float, net_cents: int, vat_cents: int}> $breakdown */
        $breakdown = [];

        foreach ($items as $item) {
            if ($item->type === WorkOrderItem::TYPE_TEXT) {
                continue;
            }

            $lineNet = $this->lineNetCents($item);
            $lineVat = $this->lineVatCents($item, $lineNet);
            $rateKey = number_format((float) $item->vat_rate, 2, '.', '');

            $netTotal += $lineNet;
            $vatTotal += $lineVat;

            if (! isset($breakdown[$rateKey])) {
                $breakdown[$rateKey] = [
                    'rate' => (float) $item->vat_rate,
                    'net_cents' => 0,
                    'vat_cents' => 0,
                ];
            }

            $breakdown[$rateKey]['net_cents'] += $lineNet;
            $breakdown[$rateKey]['vat_cents'] += $lineVat;
        }

        return [
            'net_cents' => $netTotal,
            'vat_cents' => $vatTotal,
            'gross_cents' => $netTotal + $vatTotal,
            'vat_breakdown' => array_values($breakdown),
        ];
    }

    public function lineNetCents(WorkOrderItem $item): int
    {
        $qty = (float) $item->qty;
        $discountFactor = 1 - ((float) $item->discount_percent / 100);

        return (int) round($qty * $item->unit_price_cents * $discountFactor);
    }

    public function lineVatCents(WorkOrderItem $item, ?int $lineNet = null): int
    {
        $net = $lineNet ?? $this->lineNetCents($item);
        $rate = (float) $item->vat_rate / 100;

        return (int) round($net * $rate);
    }

    public function lineGrossCents(WorkOrderItem $item): int
    {
        $net = $this->lineNetCents($item);

        return $net + $this->lineVatCents($item, $net);
    }
}
