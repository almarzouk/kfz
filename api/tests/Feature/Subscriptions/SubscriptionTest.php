<?php

use App\Domain\Subscriptions\Actions\CancelCustomerSubscription;
use App\Domain\Subscriptions\Actions\CreateCustomerSubscription;
use App\Domain\Subscriptions\Actions\GenerateSepaPain008;
use App\Domain\Subscriptions\Actions\RedeemSubscriptionEntitlement;
use App\Domain\Subscriptions\Actions\RollSubscriptionPeriods;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionPeriodInvoice;
use App\Models\SubscriptionProduct;
use App\Models\SubscriptionRedemption;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

function createSubscriptionActor(Company $company): User
{
    assignPlan($company, 'professional');
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    return $user;
}

test('product edits do not change running contract snapshots', function () {
    $company = Company::factory()->create();

    $product = withTenant($company, fn () => SubscriptionProduct::factory()->create([
        'price_cents' => 1900,
        'name' => 'Ölwechsel-Abo',
    ]));

    $subscription = withTenant($company, fn () => app(CreateCustomerSubscription::class)->execute($product, [
        'customer_id' => Customer::factory()->create()->id,
    ]));

    withTenant($company, fn () => $product->update([
        'price_cents' => 2900,
        'name' => 'Premium Ölwechsel',
    ]));

    $subscription->refresh();

    expect($subscription->product_snapshot['price_cents'])->toBe(1900)
        ->and($subscription->product_snapshot['name'])->toBe('Ölwechsel-Abo');
});

test('period roll is idempotent and creates a single invoice', function () {
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();

    $subscription = withTenant($company, function () use ($company): CustomerSubscription {
        $product = SubscriptionProduct::factory()->create(['price_cents' => 1500]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);

        return CustomerSubscription::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'product_snapshot' => [
                'name' => $product->name,
                'price_cents' => 1500,
                'interval' => 'monthly',
                'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
            ],
            'current_period_start' => '2026-06-01',
            'current_period_end' => '2026-06-30',
        ]);
    });

    $asOf = Carbon::parse('2026-07-01');

    withTenant($company, fn () => app(RollSubscriptionPeriods::class)->execute($company, $asOf));
    withTenant($company, fn () => app(RollSubscriptionPeriods::class)->execute($company, $asOf));

    $invoiceCount = withTenant($company, fn () => SubscriptionPeriodInvoice::query()
        ->where('subscription_id', $subscription->id)
        ->count());

    $documentCount = withTenant($company, fn () => BillingDocument::query()
        ->where('type', 'subscription_invoice')
        ->where('customer_id', $subscription->customer_id)
        ->count());

    expect($invoiceCount)->toBe(1)
        ->and($documentCount)->toBe(1);
});

test('cancellation sets end date according to notice period', function () {
    Carbon::setTestNow('2026-07-01 09:00:00');

    $company = Company::factory()->create();

    $subscription = withTenant($company, fn () => CustomerSubscription::factory()->create([
        'product_snapshot' => [
            'name' => 'Test-Abo',
            'price_cents' => 1000,
            'interval' => 'monthly',
            'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
            'cancellation_notice_days' => 30,
        ],
    ]));

    $cancelled = withTenant($company, fn () => app(CancelCustomerSubscription::class)->execute($subscription));

    expect($cancelled->status)->toBe(CustomerSubscription::STATUS_CANCELLED)
        ->and($cancelled->cancel_at?->toDateString())->toBe('2026-07-31');

    Carbon::setTestNow();
});

test('over-redemption is blocked within the current period', function () {
    $company = Company::factory()->create();

    [$subscription, $workOrder] = withTenant($company, function () use ($company): array {
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'customer_id' => $customer->id]);
        $product = SubscriptionProduct::factory()->create([
            'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
        ]);

        $subscription = CustomerSubscription::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'product_snapshot' => [
                'name' => $product->name,
                'price_cents' => $product->price_cents,
                'interval' => 'monthly',
                'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
            ],
        ]);

        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);

        return [$subscription, $workOrder];
    });

    withTenant($company, fn () => app(RedeemSubscriptionEntitlement::class)->execute(
        $subscription,
        $workOrder,
        'oil_change',
        'Ölwechsel (Abo)',
    ));

    expect(withTenant($company, fn () => SubscriptionRedemption::query()->count()))->toBe(1);

    expect(fn () => withTenant($company, fn () => app(RedeemSubscriptionEntitlement::class)->execute(
        $subscription->fresh(),
        $workOrder,
        'oil_change',
        'Ölwechsel (Abo)',
    )))->toThrow(ConflictHttpException::class);
});

test('sepa pain008 export contains expected structural elements', function () {
    $company = Company::factory()->create([
        'settings' => [
            'sepa_creditor_iban' => 'DE89370400440532013000',
            'sepa_creditor_bic' => 'COBADEFFXXX',
            'sepa_creditor_id' => 'DE98ZZZ09999999999',
        ],
    ]);

    withTenant($company, fn () => CustomerSubscription::factory()->create([
        'company_id' => $company->id,
        'payment' => ['iban' => 'DE89370400440532013000', 'mandate_ref' => 'MND-001'],
        'product_snapshot' => [
            'name' => 'Ölwechsel-Abo',
            'price_cents' => 1900,
            'interval' => 'monthly',
            'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
        ],
    ]));

    $result = withTenant($company, fn () => app(GenerateSepaPain008::class)->execute(
        $company,
        Carbon::parse('2026-07-10'),
    ));

    expect($result['xml'])
        ->toContain('pain.008.001.02')
        ->toContain('<CstmrDrctDbtInitn>')
        ->toContain('<DrctDbtTxInf>')
        ->toContain('<IBAN>DE89370400440532013000</IBAN>')
        ->toContain('<MndtId>MND-001</MndtId>');
});

test('portal cancellation is scoped to the authenticated customer', function () {
    Carbon::setTestNow('2026-07-01 09:00:00');

    $company = Company::factory()->create();
    $customerA = withTenant($company, fn () => Customer::factory()->create());
    $customerB = withTenant($company, fn () => Customer::factory()->create());

    $ownSubscription = withTenant($company, fn () => CustomerSubscription::factory()->create([
        'customer_id' => $customerA->id,
        'product_snapshot' => [
            'name' => 'Abo',
            'price_cents' => 1000,
            'interval' => 'monthly',
            'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
            'cancellation_notice_days' => 14,
        ],
    ]));

    $otherSubscription = withTenant($company, fn () => CustomerSubscription::factory()->create([
        'customer_id' => $customerB->id,
    ]));

    actingAsPortal($company, $customerA);

    $this->postJson("/api/v1/portal/subscriptions/{$ownSubscription->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', CustomerSubscription::STATUS_CANCELLED);

    $this->postJson("/api/v1/portal/subscriptions/{$otherSubscription->id}/cancel")
        ->assertNotFound();

    Carbon::setTestNow();
});
