<?php

use App\Domain\Inventory\Actions\ConsumeWorkOrderParts;
use App\Domain\Inventory\Actions\RecordGoodsIn;
use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Domain\Messaging\Sms\SmsGateway;
use App\Domain\Platform\Billing\FakeStripeBillingGateway;
use App\Domain\Platform\Billing\StripeBillingGateway;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Part;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Support\Observability\DegradedPath;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

test('stock consumption skip emits one record and leaves completion behaviour unchanged', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);
    $customer = withTenant($company, fn () => Customer::factory()->create());
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create(['customer_id' => $customer->id]));
    $part = withTenant($company, fn () => Part::factory()->create([
        'default_location_id' => null,
        'is_stocked' => true,
    ]));
    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'stock_consumed_at' => null,
    ]));
    $item = withTenant($company, fn () => WorkOrderItem::factory()->create([
        'company_id' => $company->id,
        'work_order_id' => $workOrder->id,
        'type' => WorkOrderItem::TYPE_PART,
        'part_id' => $part->id,
        'qty' => 1,
    ]));

    Event::fake([MessageLogged::class]);
    DegradedPath::resetCycle();

    $moved = withTenant($company, fn () => app(ConsumeWorkOrderParts::class)
        ->execute($workOrder->fresh(['items']), $user));

    expect($moved)->toBe(0)
        ->and($workOrder->fresh()->stock_consumed_at)->not->toBeNull();

    Event::assertDispatched(MessageLogged::class, function (MessageLogged $log) use ($item): bool {
        return $log->level === 'warning'
            && $log->message === 'inventory.consumption_skipped'
            && $log->context['entity_id'] === (string) $item->id
            && $log->context['reason'] === 'no_stock_location';
    });

    expect(withTenant($company, fn () => StockMovement::query()->count()))->toBe(0);
});

test('stock consumption with a location emits no skip record and still consumes', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);
    $location = withTenant($company, fn () => StockLocation::factory()->create());
    $part = withTenant($company, fn () => Part::factory()->create(['default_location_id' => $location->id]));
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
        'qty' => 1,
    ]));
    withTenant($company, fn () => app(RecordGoodsIn::class)->execute($company, [
        'part_id' => $part->id,
        'location_id' => $location->id,
        'qty' => 5,
    ]));

    Event::fake([MessageLogged::class]);
    DegradedPath::resetCycle();

    $moved = withTenant($company, fn () => app(ConsumeWorkOrderParts::class)
        ->execute($workOrder->fresh(['items']), $user));

    expect($moved)->toBe(1);
    Event::assertNotDispatched(MessageLogged::class, fn (MessageLogged $log): bool => $log->message === 'inventory.consumption_skipped');
});

test('unscoped tenant queries emit one record and still return unfiltered results', function () {
    $company = Company::factory()->create();
    Customer::factory()->create(['company_id' => $company->id]);

    Event::fake([MessageLogged::class]);
    DegradedPath::resetCycle();

    $count = Customer::query()->count();

    expect($count)->toBe(1);
    Event::assertDispatched(MessageLogged::class, function (MessageLogged $log): bool {
        return $log->message === 'tenancy.scope_unscoped'
            && $log->context['reason'] === 'no_tenant_context'
            && $log->context['entity_type'] === Customer::class;
    });

    Event::fake([MessageLogged::class]);
    DegradedPath::resetCycle();

    withTenant($company, fn () => expect(Customer::query()->count())->toBe(1));
    Event::assertNotDispatched(MessageLogged::class, fn (MessageLogged $log): bool => $log->message === 'tenancy.scope_unscoped');
});

test('non-production fake gateway resolution records the faked channel', function () {
    Event::fake([MessageLogged::class]);
    $this->app->forgetInstance(SmsGateway::class);
    $this->app->forgetInstance(StripeBillingGateway::class);

    expect(app(SmsGateway::class))->toBeInstanceOf(FakeSmsGateway::class)
        ->and(app(StripeBillingGateway::class))->toBeInstanceOf(FakeStripeBillingGateway::class);

    Event::assertDispatched(MessageLogged::class, fn (MessageLogged $log): bool => $log->message === 'gateway.resolved_fake' && $log->context['entity_id'] === 'sms');
    Event::assertDispatched(MessageLogged::class, fn (MessageLogged $log): bool => $log->message === 'gateway.resolved_fake' && $log->context['entity_id'] === 'payment');
});
