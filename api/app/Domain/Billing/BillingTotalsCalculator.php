<?php

namespace App\Domain\Billing;

use App\Models\BillingDocumentItem;
use App\Models\WorkOrderItem;
use Illuminate\Support\Collection;

final class BillingTotalsCalculator
{
    /**
     * @param  Collection<int, BillingDocumentItem>|iterable<BillingDocumentItem>  $items
     * @return array{
     *     net_cents: int,
     *     vat_cents: int,
     *     gross_cents: int,
     *     net_by_rate: array<string, int>,
     *     vat_by_rate: array<string, int>,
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

        $netByRate = [];
        $vatByRate = [];

        foreach ($breakdown as $rateKey => $entry) {
            $netByRate[$rateKey] = $entry['net_cents'];
            $vatByRate[$rateKey] = $entry['vat_cents'];
        }

        return [
            'net_cents' => $netTotal,
            'vat_cents' => $vatTotal,
            'gross_cents' => $netTotal + $vatTotal,
            'net_by_rate' => $netByRate,
            'vat_by_rate' => $vatByRate,
            'vat_breakdown' => array_values($breakdown),
        ];
    }

    public function lineNetCents(BillingDocumentItem $item): int
    {
        $qty = (float) $item->qty;
        $discountFactor = 1 - ((float) $item->discount_percent / 100);

        return (int) round($qty * $item->unit_price_cents * $discountFactor);
    }

    public function lineVatCents(BillingDocumentItem $item, ?int $lineNet = null): int
    {
        $net = $lineNet ?? $this->lineNetCents($item);
        $rate = (float) $item->vat_rate / 100;

        return (int) round($net * $rate);
    }
}
