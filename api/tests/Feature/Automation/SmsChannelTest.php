<?php

use App\Domain\Automation\Engine\ExecutionDispatcher;
use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\MessageTemplate;
use Illuminate\Support\Carbon;

test('sandbox sms is sent and delivery webhook updates communication row', function () {
    FakeSmsGateway::reset();
    Carbon::setTestNow('2026-08-08 10:00:00');

    $company = Company::factory()->create();

    withTenant($company, function () use ($company): void {
        $customer = Customer::factory()->create([
            'company_id' => $company->id,
            'mobile' => '+491701234567',
            'email' => 'sms@example.com',
        ]);

        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'granted' => true,
            'source' => 'manual',
        ]);

        MessageTemplate::query()->create([
            'company_id' => $company->id,
            'key' => 'sms_test',
            'channel' => 'sms',
            'body' => 'Test SMS für {{customer.email}}',
        ]);

        $rule = AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => 'SMS Test',
            'is_active' => true,
            'version' => 1,
            'trigger' => ['type' => 'manual'],
            'conditions' => [],
            'steps' => [],
            'goal' => null,
            'channel_policy' => ['max_msgs_per_customer_per_week' => 5],
        ]);

        $occurrence = AutomationOccurrence::query()->create([
            'company_id' => $company->id,
            'rule_id' => $rule->id,
            'rule_version' => 1,
            'occurrence_key' => 'manual:'.$customer->id,
            'anchor_date' => now()->toDateString(),
            'subject_type' => 'customer',
            'subject_id' => $customer->id,
            'status' => 'active',
            'due_at' => now(),
        ]);

        AutomationExecution::query()->create([
            'company_id' => $company->id,
            'occurrence_id' => $occurrence->id,
            'step_index' => 0,
            'action' => 'message.send',
            'params' => ['channel' => 'sms', 'template' => 'sms_test'],
            'status' => AutomationExecution::STATUS_PLANNED,
            'planned_at' => now(),
        ]);
    });

    withTenant($company, fn () => app(ExecutionDispatcher::class)->dispatchDue($company, now()));

    $communication = Communication::query()
        ->where('channel', 'sms')
        ->where('sent_by_type', 'automation')
        ->first();

    expect($communication)->not->toBeNull()
        ->and($communication->status)->toBe('sent')
        ->and(FakeSmsGateway::$sent)->toHaveCount(1);

    $this->postJson('/api/v1/webhooks/seven-io/sms', [
        'msg_id' => $communication->provider_message_id,
        'status' => 'delivered',
    ])->assertOk();

    expect($communication->fresh()->delivery_status)->toBe('delivered')
        ->and($communication->fresh()->delivered_at)->not->toBeNull();

    Carbon::setTestNow();
});

test('no sms consent skips automation execution with reason visible in ledger', function () {
    Carbon::setTestNow('2026-08-08 10:00:00');

    $company = Company::factory()->create();
    $user = withTenant($company, fn () => createBillingActor($company));

    withTenant($company, function () use ($company): void {
        $customer = Customer::factory()->create([
            'company_id' => $company->id,
            'mobile' => '+491701234567',
            'email' => 'ohne@example.com',
        ]);

        MessageTemplate::query()->create([
            'company_id' => $company->id,
            'key' => 'sms_test',
            'channel' => 'sms',
            'body' => 'Erinnerung',
        ]);

        $rule = AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => 'SMS consent test',
            'is_active' => true,
            'version' => 1,
            'trigger' => ['type' => 'manual'],
            'conditions' => [],
            'steps' => [],
            'goal' => null,
        ]);

        $occurrence = AutomationOccurrence::query()->create([
            'company_id' => $company->id,
            'rule_id' => $rule->id,
            'rule_version' => 1,
            'occurrence_key' => 'manual:'.$customer->id,
            'anchor_date' => now()->toDateString(),
            'subject_type' => 'customer',
            'subject_id' => $customer->id,
            'status' => 'active',
            'due_at' => now(),
        ]);

        AutomationExecution::query()->create([
            'company_id' => $company->id,
            'occurrence_id' => $occurrence->id,
            'step_index' => 0,
            'action' => 'message.send',
            'params' => ['channel' => 'sms', 'template' => 'sms_test'],
            'status' => AutomationExecution::STATUS_PLANNED,
            'planned_at' => now(),
        ]);
    });

    withTenant($company, fn () => app(ExecutionDispatcher::class)->dispatchDue($company, now()));

    $execution = AutomationExecution::query()
        ->where('status', AutomationExecution::STATUS_SKIPPED)
        ->first();

    expect($execution?->status_reason)->toBe('no_consent');

    $this->actingAs($user)
        ->getJson('/api/v1/automation/ledger?status=skipped')
        ->assertOk()
        ->assertJsonPath('data.0.status_reason', 'no_consent');

    Carbon::setTestNow();
});

test('rate cap blocks additional automation sends in the same week', function () {
    Carbon::setTestNow('2026-07-18 10:00:00');

    $company = Company::factory()->create();

    withTenant($company, function () use ($company): void {
        $customer = Customer::factory()->create([
            'company_id' => $company->id,
            'email' => 'cap@example.com',
        ]);

        Communication::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'email',
            'direction' => 'outbound',
            'status' => 'sent',
            'sent_by_type' => 'automation',
            'created_at' => now(),
        ]);

        Communication::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'email',
            'direction' => 'outbound',
            'status' => 'sent',
            'sent_by_type' => 'automation',
            'created_at' => now(),
        ]);

        $rule = AutomationRule::query()->create([
            'company_id' => $company->id,
            'name' => 'Cap test',
            'is_active' => true,
            'version' => 1,
            'trigger' => ['type' => 'manual'],
            'conditions' => [],
            'steps' => [],
            'goal' => null,
            'channel_policy' => ['max_msgs_per_customer_per_week' => 2],
        ]);

        $occurrence = AutomationOccurrence::query()->create([
            'company_id' => $company->id,
            'rule_id' => $rule->id,
            'rule_version' => 1,
            'occurrence_key' => 'manual:'.$customer->id,
            'anchor_date' => now()->toDateString(),
            'subject_type' => 'customer',
            'subject_id' => $customer->id,
            'status' => 'active',
            'due_at' => now(),
        ]);

        AutomationExecution::query()->create([
            'company_id' => $company->id,
            'occurrence_id' => $occurrence->id,
            'step_index' => 0,
            'action' => 'message.send',
            'params' => ['channel' => 'email', 'template' => 'wheel_bolt_reminder'],
            'status' => AutomationExecution::STATUS_PLANNED,
            'planned_at' => now(),
        ]);
    });

    withTenant($company, fn () => app(ExecutionDispatcher::class)->dispatchDue($company, now()));

    expect(
        AutomationExecution::query()->where('status', AutomationExecution::STATUS_SKIPPED)->value('status_reason'),
    )->toBe('rate_cap');

    Carbon::setTestNow();
});
