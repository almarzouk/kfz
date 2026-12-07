<?php

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\Appointment;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\WorkshopResource;
use App\Notifications\InternalAutomationNotification;
use Illuminate\Support\Carbon;

test('review request recipe is suppressed for customers with complaint tag', function () {
    $company = Company::factory()->create();
    seedStarterRecipes($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'tags' => ['complaint'],
    ]));

    $document = withTenant($company, fn () => BillingDocument::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'type' => BillingDocumentType::Invoice,
        'status' => BillingDocumentStatus::Finalized,
        'finalized_at' => now(),
    ]));

    $rule = AutomationRule::query()->where('recipe_key', 'R12_review_request')->first();
    expect($rule)->not->toBeNull();

    withTenant($company, fn () => app(RuleEngine::class)->handleInvoicePaid($document));

    expect(AutomationOccurrence::query()->where('rule_id', $rule->id)->count())->toBe(0);
});

test('notifications index returns unread count', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    $user->notify(new InternalAutomationNotification('Test', 'Body', 'exec-1'));

    $response = $this->actingAs($user)
        ->getJson('/api/v1/notifications?unread_only=1')
        ->assertOk();

    expect($response->json('meta.unread_count'))->toBeGreaterThan(0)
        ->and($response->json('data.0.data.title'))->toBe('Test');
});

test('no show recipe creates occurrence when appointment is missed', function () {
    Carbon::setTestNow('2026-07-16 10:00:00');

    $company = Company::factory()->create();
    seedStarterRecipes($company);

    $appointment = withTenant($company, function () use ($company) {
        $resource = WorkshopResource::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $startsAt = now()->subHour();

        return Appointment::factory()
            ->forCustomer($customer)
            ->onResource($resource)
            ->create([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHour(),
                'status' => 'geplant',
            ]);
    });

    $rule = withTenant($company, fn () => AutomationRule::query()->where('recipe_key', 'R14_no_show')->first());
    expect($rule)->not->toBeNull();

    withTenant($company, fn () => app(RuleEngine::class)->handleAppointmentMissed($appointment));

    expect(withTenant($company, fn () => AutomationOccurrence::query()->where('rule_id', $rule->id)->count()))->toBe(1);

    Carbon::setTestNow();
});

test('extended recipes are seeded for new tenants', function () {
    $company = Company::factory()->create();
    seedStarterRecipes($company);

    $keys = AutomationRule::query()->whereNotNull('recipe_key')->pluck('recipe_key')->all();

    expect($keys)->toContain('R4_inspection')
        ->and($keys)->toContain('R12_review_request')
        ->and($keys)->toContain('R14_no_show');
});
