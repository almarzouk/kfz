<?php

namespace App\Domain\Platform\Demo;

use App\Domain\Subscriptions\Support\SubscriptionProductSnapshot;
use App\Models\CustomerSubscription;
use App\Models\Part;
use App\Models\StockLevel;
use App\Models\StockLocation;
use App\Models\SubscriptionProduct;
use App\Models\TireStorage;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Random\Randomizer;

/**
 * Parts on the shelf, tyre sets in the racks and service contracts of the demo
 * workshop. Must run inside the demo company's tenant context.
 */
final class DemoStoreRooms
{
    /** SKU, name, category, unit, bought for, sold for (cents), minimum, target, on the shelf */
    private const PARTS = [
        ['OEL-5W30', 'Motoröl 5W-30 Longlife', 'Öle', 'l', 690, 1490, 60, 200, 148],
        ['OEL-0W20', 'Motoröl 0W-20', 'Öle', 'l', 780, 1690, 40, 120, 34],
        ['FIL-OEL-VAG', 'Ölfilter VAG 1.0 bis 2.0', 'Filter', 'Stk', 480, 1250, 8, 24, 19],
        ['FIL-OEL-FOR', 'Ölfilter Ford 1.0 EcoBoost', 'Filter', 'Stk', 520, 1290, 6, 16, 11],
        ['FIL-LUF-VAG', 'Luftfilter VAG', 'Filter', 'Stk', 890, 2190, 5, 15, 9],
        ['FIL-INN-AK', 'Innenraumfilter Aktivkohle', 'Filter', 'Stk', 940, 2490, 10, 30, 7],
        ['BRE-BEL-VA', 'Bremsbeläge vorne, Satz', 'Bremsen', 'Satz', 2650, 6490, 6, 18, 13],
        ['BRE-BEL-HA', 'Bremsbeläge hinten, Satz', 'Bremsen', 'Satz', 2290, 5490, 6, 16, 8],
        ['BRE-SCH-280', 'Bremsscheibe 280 mm', 'Bremsen', 'Stk', 3190, 7490, 4, 14, 10],
        ['BRE-SCH-312', 'Bremsscheibe 312 mm', 'Bremsen', 'Stk', 3890, 8990, 4, 12, 2],
        ['BRE-FLU', 'Bremsflüssigkeit DOT 4', 'Bremsen', 'l', 520, 1390, 10, 40, 26],
        ['BAT-60', 'Batterie 60 Ah EFB', 'Elektrik', 'Stk', 7450, 14900, 2, 6, 4],
        ['BAT-70', 'Batterie 70 Ah AGM', 'Elektrik', 'Stk', 10900, 20900, 2, 6, 3],
        ['LAM-H7', 'Glühlampe H7 12 V', 'Elektrik', 'Stk', 290, 990, 12, 40, 31],
        ['WIS-600', 'Wischerblatt 600 mm', 'Sonstiges', 'Stk', 640, 1690, 8, 24, 16],
        ['KLI-R1234', 'Kältemittel R1234yf', 'Sonstiges', 'kg', 8900, 16900, 3, 10, 5],
    ];

    /** Name, description, price in cents, interval, services covered */
    private const PRODUCTS = [
        ['Rundum-Wartung', 'Ölwechsel und Inspektion einmal im Jahr', 2490, 'monthly', [['service_type' => 'oil_change', 'qty' => 1], ['service_type' => 'inspection', 'qty' => 1]]],
        ['Räderwechsel mit Einlagerung', 'Zweimal wechseln, ein Satz bleibt bei uns', 11900, 'yearly', [['service_type' => 'tire_change', 'qty' => 2]]],
        ['Klima-Check', 'Klimaservice einmal im Jahr', 7900, 'yearly', [['service_type' => 'ac_service', 'qty' => 1]]],
    ];

    private const RACKS = ['A', 'B', 'C'];

    private const PER_RACK = 12;

    public function __construct(private readonly SubscriptionProductSnapshot $snapshot) {}

    public function seed(Randomizer $random, Carbon $now): void
    {
        $this->parts();
        $this->tyres($random, $now);
        $this->contracts($random, $now);
    }

    private function parts(): void
    {
        $locations = [];

        foreach (self::PARTS as [$sku, $name, $category, $unit, $buy, $sell, $minimum, $target, $quantity]) {
            $location = $locations[$category] ??= StockLocation::query()->create([
                'code' => 'R'.(count($locations) + 1),
                'name' => $category,
                'sort' => count($locations),
            ]);
            $part = Part::query()->create([
                'sku' => $sku,
                'name' => $name,
                'category' => $category,
                'unit' => $unit,
                'purchase_price_cents' => $buy,
                'sale_price_cents' => $sell,
                'min_stock' => $minimum,
                'target_stock' => $target,
                'default_location_id' => $location->id,
            ]);
            StockLevel::query()->create(['part_id' => $part->id, 'location_id' => $location->id, 'qty' => $quantity]);
        }
    }

    /** From April to September the winter wheels are in the racks, otherwise the summer wheels. */
    private function tyres(Randomizer $random, Carbon $now): void
    {
        $winterStored = $now->month >= 4 && $now->month <= 9;
        $changed = $now->copy()->month($winterStored ? 4 : 10)->startOfMonth();
        $changed = $changed->greaterThan($now) ? $changed->subYear() : $changed;
        $days = max(1, min(45, (int) $changed->diffInDays($now)));
        $place = 0;

        foreach (Vehicle::query()->orderBy('created_at')->orderBy('id')->limit(120)->get() as $vehicle) {
            if ($place >= count(self::RACKS) * self::PER_RACK) {
                break;
            }
            if ($random->getInt(1, 100) > 45) {
                continue;
            }
            // Every fifth place stays empty.
            if ($random->getInt(1, 5) === 1) {
                $place++;
            }

            // Most sets are good for another season, every eighth one is worn.
            $depth = $random->getInt(1, 8) === 1 ? $random->getInt(20, 28) : $random->getInt(36, 76);

            TireStorage::query()->create([
                'customer_id' => $vehicle->customer_id,
                'vehicle_id' => $vehicle->id,
                'season' => $winterStored ? 'winter' : 'sommer',
                'wheels' => array_map(fn (string $position): array => [
                    'position' => $position,
                    'tread_mm' => ($depth + $random->getInt(0, 6)) / 10,
                ], ['VL', 'VR', 'HL', 'HR']),
                'location_code' => self::RACKS[min(intdiv($place, self::PER_RACK), count(self::RACKS) - 1)].'-'.str_pad((string) ($place % self::PER_RACK + 1), 2, '0', STR_PAD_LEFT),
                'fee_cents' => 4900,
                'label_token' => 'demo-'.bin2hex($random->getBytes(8)),
                'stored_at' => $changed->copy()->addDays($random->getInt(0, $days))->toDateString(),
            ]);
            $place++;
        }
    }

    private function contracts(Randomizer $random, Carbon $now): void
    {
        $products = array_map(fn (array $row): SubscriptionProduct => SubscriptionProduct::query()->create([
            'name' => $row[0],
            'description' => $row[1],
            'price_cents' => $row[2],
            'interval' => $row[3],
            'entitlements' => $row[4],
            'cancellation_notice_days' => 30,
        ]), self::PRODUCTS);

        foreach (Vehicle::query()->orderBy('created_at')->orderBy('id')->limit(22)->get() as $i => $vehicle) {
            $product = $products[[0, 1, 0, 2, 1][$i % 5]];
            $started = $now->copy()->subDays($random->getInt(20, 330))->startOfDay();
            $start = $started->copy();
            $next = fn (Carbon $from): Carbon => $product->interval === 'yearly' ? $from->copy()->addYear() : $from->copy()->addMonthNoOverflow();

            while ($next($start)->lessThanOrEqualTo($now)) {
                $start = $next($start);
            }

            CustomerSubscription::query()->create([
                'customer_id' => $vehicle->customer_id,
                'vehicle_id' => $vehicle->id,
                'product_id' => $product->id,
                'product_snapshot' => $this->snapshot->fromProduct($product),
                'status' => 'active',
                'started_at' => $started->toDateString(),
                'current_period_start' => $start->toDateString(),
                'current_period_end' => $next($start)->subDay()->toDateString(),
                'cancel_at' => $i % 9 === 4 ? $next($start)->subDay()->toDateString() : null,
            ]);
        }
    }
}
