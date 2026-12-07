<?php

use App\Domain\Inventory\Actions\ConsumeWorkOrderParts;
use App\Domain\Inventory\Actions\RecordGoodsIn;
use App\Domain\Inventory\Actions\RecordStockMovement;
use App\Domain\Inventory\Actions\VerifyStockLedger;
use App\Domain\Inventory\Queries\PurchaseSuggestionQuery;
use App\Models\AutomationExecution;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Part;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

test('ledger sum equals cached stock level', function () {
    $company = Company::factory()->create();
    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create(['default_location_id' => $location->id]));

    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'qty' => 5,
        'unit_cost_cents' => 1000,
    ]));

    expect(app(VerifyStockLedger::class)->isHealthy())->toBeTrue();
});

test('goods in optionally updates purchase price and sale markup', function () {
    $company = Company::factory()->create();
    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create([
        'purchase_price_cents' => 500,
        'sale_price_cents' => 1000,
    ]));

    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'qty' => 1,
        'unit_cost_cents' => 1000,
        'update_purchase_price' => true,
    ]));

    $part->refresh();
    expect($part->purchase_price_cents)->toBe(1000)
        ->and($part->sale_price_cents)->toBe(2000);
});

test('negative stock is blocked unless tenant allows it', function () {
    $company = Company::factory()->create();
    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create(['default_location_id' => $location->id]));

    expect(fn () => withTenant($company, function () use ($company, $part, $location): void {
        app(RecordStockMovement::class)->execute($company, [
            'part_id' => $part->id,
            'location_id' => $location->id,
            'type' => StockMovement::TYPE_CONSUMPTION,
            'qty' => -1,
        ]);
    }))->toThrow(ConflictHttpException::class);
});

test('work order completion books part consumption exactly once', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create(['default_location_id' => $location->id]));

    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'qty' => 10,
    ]));

    $customer = withTenant($company, fn () => Customer::factory()->create());
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create(['customer_id' => $customer->id]));

    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
    ]));

    withTenant($company, fn () => WorkOrderItem::factory()->create([
        'company_id' => $company->id,
        'work_order_id' => $workOrder->id,
        'type' => WorkOrderItem::TYPE_PART,
        'part_id' => $part->id,
        'qty' => 2,
    ]));

    $first = withTenant($company, fn () => app(ConsumeWorkOrderParts::class)
        ->execute($workOrder->fresh(['items']), $user));
    $second = withTenant($company, fn () => app(ConsumeWorkOrderParts::class)
        ->execute($workOrder->fresh(['items']), $user));

    expect($first)->toBe(1)->and($second)->toBe(0);

    $movements = withTenant($company, fn () => StockMovement::query()
        ->where('type', StockMovement::TYPE_CONSUMPTION)
        ->where('reference', $workOrder->number)
        ->count());

    expect($movements)->toBe(1);
});

test('below minimum event fires once per crossing with hysteresis', function () {
    $company = Company::factory()->create();

    withTenant($company, fn () => AutomationRule::query()->create([
        'name' => 'Low stock task',
        'trigger' => ['type' => 'inventory.below_minimum'],
        'conditions' => [],
        'steps' => [[
            'offset_days' => 0,
            'action' => 'task.create',
            'params' => ['title' => 'Nachbestellen: {{part.name}}'],
        ]],
        'goal' => null,
        'is_active' => true,
        'version' => 1,
    ]));

    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create([
        'min_stock' => 5,
        'default_location_id' => $location->id,
    ]));

    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'qty' => 10,
    ]));

    withTenant($company, fn () => app(RecordStockMovement::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'type' => StockMovement::TYPE_CONSUMPTION,
        'qty' => -8,
    ]));

    $executionsAfterFirst = AutomationExecution::query()->count();
    expect($executionsAfterFirst)->toBe(1);

    withTenant($company, fn () => app(RecordStockMovement::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'type' => StockMovement::TYPE_CONSUMPTION,
        'qty' => -1,
    ]));

    expect(AutomationExecution::query()->count())->toBe($executionsAfterFirst);
});

test('purchase suggestions group parts by supplier', function () {
    $company = Company::factory()->create();
    $supplierA = withTenant($company, fn () => Supplier::factory()->create(['name' => 'Supplier A']));
    $supplierB = withTenant($company, fn () => Supplier::factory()->create(['name' => 'Supplier B']));
    $location = withTenant($company, fn () => StockLocation::factory()->create());

    $partA = withTenant($company, fn () => Part::factory()->create([
        'supplier_id' => $supplierA->id,
        'min_stock' => 5,
        'default_location_id' => $location->id,
    ]));
    $partB = withTenant($company, fn () => Part::factory()->create([
        'supplier_id' => $supplierB->id,
        'min_stock' => 3,
        'default_location_id' => $location->id,
    ]));

    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $partA->id,
        'location_id' => $location->id,
        'qty' => 1,
    ]));
    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $partB->id,
        'location_id' => $location->id,
        'qty' => 1,
    ]));

    $groups = withTenant($company, fn () => app(PurchaseSuggestionQuery::class)->groupedBySupplier());

    expect($groups)->toHaveCount(2)
        ->and(collect($groups)->pluck('supplier.name')->sort()->values()->all())->toBe(['Supplier A', 'Supplier B']);
});
