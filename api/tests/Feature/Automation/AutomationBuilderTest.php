<?php

use App\Domain\Automation\Schedules\ServiceType;
use App\Mail\CustomerServiceMail;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\Company;
use App\Models\MessageTemplate;
use App\Models\ServiceSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

function inspectionRulePayload(): array
{
    return [
        'name' => 'Inspektion-Erinnerung',
        'trigger' => [
            'type' => 'schedule.service_due',
            'service_type' => ServiceType::Inspection->value,
            'offsets_days' => [-21, -3],
        ],
        'conditions' => [
            ['field' => 'vehicle.status', 'op' => 'eq', 'value' => 'active'],
            ['field' => 'customer.reachable_via', 'op' => 'any', 'value' => ['email', 'sms']],
        ],
        'steps' => [
            [
                'offset_days' => -21,
                'action' => 'message.send',
                'params' => ['channel' => 'email', 'template' => 'inspection_reminder_21'],
            ],
            [
                'offset_days' => -3,
                'action' => 'message.send',
                'params' => ['channel' => 'sms', 'template' => 'inspection_reminder_3'],
            ],
        ],
        'goal' => [
            'type' => 'appointment.booked',
            'service_types' => [ServiceType::Inspection->value],
            'window' => 'occurrence',
            'cancels_pending' => true,
        ],
        'channel_policy' => [
            'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
            'max_msgs_per_customer_per_week' => 2,
        ],
        'attribution_days' => 30,
    ];
}

function seedInspectionTemplates(Company $company): void
{
    withTenant($company, function () use ($company): void {
        MessageTemplate::query()->firstOrCreate(
            ['company_id' => $company->id, 'key' => 'inspection_reminder_21', 'channel' => 'email'],
            ['subject' => 'Inspektion fällig', 'body' => 'Hallo {{customer.name}}, Inspektion für {{vehicle.plate}} am {{due_date}}. {{booking_link}}'],
        );
        MessageTemplate::query()->firstOrCreate(
            ['company_id' => $company->id, 'key' => 'inspection_reminder_3', 'channel' => 'sms'],
            ['subject' => null, 'body' => 'Inspektion in 3 Tagen: {{vehicle.plate}}'],
        );
    });
}

function actingAsBuilderOwner(Company $company): User
{
    assignPlan($company, 'professional');
    $user = User::factory()->create(['company_id' => $company->id, 'email' => 'owner@werkstatt.test']);
    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    return $user;
}

test('custom inspection rule can be created and dry-run previewed', function () {
    $company = Company::factory()->create();
    seedInspectionTemplates($company);
    withTenant($company, function () use ($company): void {
        ['vehicle' => $vehicle] = createVehicleWithOilSchedule($company, now()->addDays(14)->toDateString());
        ServiceSchedule::query()
            ->where('vehicle_id', $vehicle->id)
            ->update(['service_type' => ServiceType::Inspection->value]);
    });
    $user = actingAsBuilderOwner($company);

    $this->actingAs($user);

    $create = $this->postJson('/api/v1/automation/rules', inspectionRulePayload())
        ->assertCreated()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.version', 1);

    $ruleId = $create->json('data.id');

    $this->postJson('/api/v1/automation/rules/dry-run', [
        'rule_id' => $ruleId,
        'horizon_days' => 30,
    ])
        ->assertOk()
        ->assertJsonPath('data.affected_count', 1)
        ->assertJsonStructure(['data' => ['samples', 'sample_message']]);
});

test('activation requires preview acknowledgement', function () {
    $company = Company::factory()->create();
    seedInspectionTemplates($company);
    $user = actingAsBuilderOwner($company);

    $this->actingAs($user);

    $ruleId = $this->postJson('/api/v1/automation/rules', inspectionRulePayload())
        ->json('data.id');

    $this->postJson("/api/v1/automation/rules/{$ruleId}/activate", [
        'preview_acknowledged' => false,
    ])->assertUnprocessable();

    $this->postJson("/api/v1/automation/rules/{$ruleId}/activate", [
        'preview_acknowledged' => true,
    ])->assertOk()
        ->assertJsonPath('data.is_active', true);
});

test('editing active rule bumps version while in-flight occurrences keep old version', function () {
    Carbon::setTestNow('2027-06-01 09:00:00');

    $company = Company::factory()->create();
    seedInspectionTemplates($company);

    $user = actingAsBuilderOwner($company);
    $this->actingAs($user);

    $ruleId = $this->postJson('/api/v1/automation/rules', inspectionRulePayload())->json('data.id');

    $this->postJson("/api/v1/automation/rules/{$ruleId}/activate", [
        'preview_acknowledged' => true,
    ])->assertOk();

    ['vehicle' => $vehicle] = withTenant($company, function () use ($company) {
        $data = createVehicleWithOilSchedule($company, '2027-07-15');
        ServiceSchedule::query()
            ->where('vehicle_id', $data['vehicle']->id)
            ->update(['service_type' => ServiceType::Inspection->value]);

        return $data;
    });

    runAutomationTick($company);

    $occurrence = AutomationOccurrence::query()->where('rule_id', $ruleId)->firstOrFail();
    expect($occurrence->rule_version)->toBe(1)
        ->and($occurrence->executions()->count())->toBe(2);

    $this->putJson("/api/v1/automation/rules/{$ruleId}", array_merge(inspectionRulePayload(), [
        'name' => 'Inspektion v2',
        'steps' => [
            [
                'offset_days' => -21,
                'action' => 'message.send',
                'params' => ['channel' => 'email', 'template' => 'inspection_reminder_21'],
            ],
            [
                'offset_days' => -3,
                'action' => 'task.create',
                'params' => ['title' => 'Anrufen: Inspektion'],
            ],
        ],
    ]))->assertOk()
        ->assertJsonPath('data.version', 2);

    $occurrence->refresh();
    expect($occurrence->rule_version)->toBe(1)
        ->and($occurrence->executions()->where('action', 'message.send')->count())->toBe(2);

    Carbon::setTestNow();
});

test('test send delivers email to owner address', function () {
    Mail::fake();

    $company = Company::factory()->create();
    seedInspectionTemplates($company);
    $user = actingAsBuilderOwner($company);

    $this->actingAs($user);

    $ruleId = $this->postJson('/api/v1/automation/rules', inspectionRulePayload())->json('data.id');

    $this->postJson("/api/v1/automation/rules/{$ruleId}/test-send", [
        'step_index' => 0,
    ])->assertOk()
        ->assertJsonPath('data.sent_to', 'owner@werkstatt.test');

    Mail::assertSent(CustomerServiceMail::class, function (CustomerServiceMail $mail): bool {
        return str_contains($mail->subjectLine, '[Test]');
    });
});

test('recipe activation via patch requires preview acknowledgement', function () {
    $company = Company::factory()->create();
    seedStarterRecipes($company);
    $user = actingAsBuilderOwner($company);

    $rule = AutomationRule::query()->where('recipe_key', 'R1_oil_change')->firstOrFail();

    $this->actingAs($user);

    $this->patchJson("/api/v1/automation/recipes/{$rule->id}", [
        'is_active' => false,
        'preview_acknowledged' => true,
    ])->assertOk();

    $this->patchJson("/api/v1/automation/recipes/{$rule->id}", [
        'is_active' => true,
    ])->assertStatus(422);

    $this->patchJson("/api/v1/automation/recipes/{$rule->id}", [
        'is_active' => true,
        'preview_acknowledged' => true,
    ])->assertOk();
});
