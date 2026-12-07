<?php

use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Billing\FakeStripeBillingGateway;
use App\Domain\Platform\Billing\UsageLimitService;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserInvitation;

test('billing summary returns plan usage and checkout url', function () {
    $company = Company::factory()->create(['billing_status' => BillingStatus::TRIALING]);
    $user = User::factory()->create(['company_id' => $company->id]);
    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/platform/billing')->assertOk();

    expect($response->json('data.billing_status'))->toBe('trialing')
        ->and($response->json('data.usage.users.usage'))->toBe(1)
        ->and($response->json('data.plans'))->not->toBeEmpty();

    $professional = Plan::query()->where('key', 'professional')->firstOrFail();

    $checkout = $this->postJson('/api/v1/platform/billing/checkout', [
        'plan_key' => 'professional',
        'cycle' => 'monthly',
    ])->assertOk();

    expect($checkout->json('data.url'))->toContain('checkout.stripe.test');
});

test('stripe webhook activates subscription after checkout', function () {
    $company = Company::factory()->create(['billing_status' => BillingStatus::TRIALING]);
    $professional = Plan::query()->where('key', 'professional')->firstOrFail();

    /** @var FakeStripeBillingGateway $gateway */
    $gateway = app(FakeStripeBillingGateway::class);
    $gateway->ensureCustomer($company);
    $gateway->simulateCheckoutCompleted($company->fresh(), $professional, 'monthly');

    $company->refresh();

    expect($company->billing_status)->toBe(BillingStatus::ACTIVE)
        ->and($company->plan_id)->toBe($professional->id)
        ->and($company->stripe_subscription_id)->not->toBeNull();

    $gateway->simulatePaymentFailed($company->fresh());
    expect($company->fresh()->billing_status)->toBe(BillingStatus::PAST_DUE);

    $gateway->simulateInvoicePaid($company->fresh());
    expect($company->fresh()->billing_status)->toBe(BillingStatus::ACTIVE);
});

test('trial expiry suspends tenant without subscription', function () {
    $company = Company::factory()->create([
        'billing_status' => BillingStatus::TRIALING,
        'trial_ends_at' => now()->subDay(),
    ]);

    $this->artisan('billing:expire-trials')->assertSuccessful();

    expect($company->fresh()->billing_status)->toBe(BillingStatus::SUSPENDED);
});

test('automation send cap pauses queue at 100 percent', function () {
    $company = Company::factory()->create();
    $company->forceFill(['limits_override' => ['automation_sends' => 1]])->save();

    $usage = app(UsageLimitService::class);
    $usage->recordAutomationSend($company->fresh());

    expect($usage->isAutomationPaused($company->fresh()))->toBeTrue()
        ->and($usage->allowsAutomationSend($company->fresh()))->toBeFalse();
});

test('user invite blocked at plan limit', function () {
    $company = Company::factory()->create();
    $company->forceFill(['limits_override' => ['users' => 1]])->save();

    User::factory()->create(['company_id' => $company->id]);

    $invitation = UserInvitation::factory()->create([
        'company_id' => $company->id,
    ]);

    $token = 'test-invite-token';
    $invitation->forceFill(['token_hash' => hash('sha256', $token)])->save();

    $this->postJson('/api/v1/auth/invitation/'.$token.'/accept', [
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertStatus(402);
});
