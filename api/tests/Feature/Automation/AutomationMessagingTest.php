<?php

use App\Domain\Automation\Actions\ToggleAutomationRecipe;
use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Messaging\TemplateRenderer;
use App\Mail\CustomerServiceMail;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MessageTemplate;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

test('tire change follow-up email is rendered with booking link at T+3d', function () {
    Mail::fake();
    Carbon::setTestNow('2026-07-18 10:00:00');
    config(['app.frontend_url' => 'https://app.werkstatt.test']);

    $company = Company::factory()->create();
    seedStarterRecipes($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

    $record = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-15',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, fn () => ServiceRecorded::dispatch($record));

    runAutomationTick($company);

    Mail::assertSent(CustomerServiceMail::class, function (CustomerServiceMail $mail) use ($vehicle, $customer, $company): bool {
        return str_contains($mail->body, 'https://app.werkstatt.test/w/'.$company->slug.'/termin?vehicle='.$vehicle->id)
            && str_contains($mail->body, CustomerDisplayName::for($customer));
    });

    $communication = Communication::query()
        ->where('sent_by_type', 'automation')
        ->where('channel', 'email')
        ->first();

    expect($communication)->not->toBeNull()
        ->and($communication->status)->toBe('sent');

    Carbon::setTestNow();
});

test('template edit affects the next render only', function () {
    Mail::fake();
    Carbon::setTestNow('2026-07-18 10:00:00');

    $company = Company::factory()->create();
    seedStarterRecipes($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

    $record = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-15',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, fn () => ServiceRecorded::dispatch($record));

    withTenant($company, function (): void {
        MessageTemplate::query()
            ->where('key', 'wheel_bolt_reminder')
            ->update(['body' => 'Individueller Hinweis für {{customer.name}} — {{booking_link}}']);
    });

    runAutomationTick($company);

    Mail::assertSent(CustomerServiceMail::class, function (CustomerServiceMail $mail) use ($customer): bool {
        return str_contains($mail->body, 'Individueller Hinweis für '.CustomerDisplayName::for($customer))
            && ! str_contains($mail->body, '{{booking_link}}');
    });

    $firstCommunication = Communication::query()->where('sent_by_type', 'automation')->firstOrFail();

    withTenant($company, function (): void {
        MessageTemplate::query()
            ->where('key', 'wheel_bolt_reminder')
            ->update(['body' => 'Zweite Version für {{customer.name}}']);
    });

    $secondCustomer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'type' => 'private',
        'email' => 'zwei@example.com',
        'first_name' => 'Zweiter',
        'last_name' => 'Kunde',
        'company_name' => null,
    ]));

    $secondVehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $secondCustomer->id,
    ]));

    $secondRecord = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $secondVehicle->id,
        'customer_id' => $secondCustomer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-16',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, fn () => ServiceRecorded::dispatch($secondRecord));

    Carbon::setTestNow('2026-07-19 10:00:00');
    runAutomationTick($company);

    $sentBodies = Mail::sent(CustomerServiceMail::class)->map(fn (CustomerServiceMail $mail) => $mail->body)->all();

    expect($sentBodies[0])->toContain('Individueller Hinweis')
        ->and($sentBodies[1])->toContain('Zweite Version für '.CustomerDisplayName::for($secondCustomer))
        ->and($firstCommunication->fresh()->body_preview)->toContain('Individueller Hinweis');

    Carbon::setTestNow();
});

test('toggling recipe off cancels planned executions but keeps sent history', function () {
    Carbon::setTestNow('2026-07-15 14:00:00');

    $company = Company::factory()->create();
    seedStarterRecipes($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

    $record = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-15',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, fn () => ServiceRecorded::dispatch($record));

    $rule = AutomationRule::query()->where('recipe_key', 'R2_wheel_bolt')->firstOrFail();
    $occurrence = AutomationOccurrence::query()->where('rule_id', $rule->id)->firstOrFail();

    $occurrence->executions()->update([
        'status' => AutomationExecution::STATUS_SENT,
        'executed_at' => now(),
    ]);

    $recordTwo = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-16',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, fn () => ServiceRecorded::dispatch($recordTwo));

    $plannedBefore = AutomationExecution::query()
        ->where('status', AutomationExecution::STATUS_PLANNED)
        ->count();

    expect($plannedBefore)->toBe(1);

    withTenant($company, fn () => app(ToggleAutomationRecipe::class)->execute($rule, false));

    expect(
        AutomationExecution::query()->where('status', AutomationExecution::STATUS_PLANNED)->count(),
    )->toBe(0)
        ->and(
            AutomationExecution::query()
                ->where('status', AutomationExecution::STATUS_CANCELLED)
                ->where('status_reason', 'rule_deactivated')
                ->count(),
        )->toBe(1)
        ->and(
            AutomationExecution::query()->where('status', AutomationExecution::STATUS_SENT)->count(),
        )->toBe(1);

    Carbon::setTestNow();
});

test('template renderer only resolves whitelisted placeholders', function () {
    $renderer = app(TemplateRenderer::class);

    $rendered = $renderer->render(
        'Hallo {{customer.name}}',
        'Unbekannt: {{evil.payload}} — {{vehicle.plate}}',
        [
            'customer.name' => 'Max Mustermann',
            'evil.payload' => 'XSS',
            'vehicle.plate' => 'B-WM 123',
        ],
    );

    expect($rendered['subject'])->toBe('Hallo Max Mustermann')
        ->and($rendered['body'])->toBe('Unbekannt: {{evil.payload}} — B-WM 123');
});

test('tenant provisioning seeds starter recipes and templates', function () {
    $company = Company::factory()->create();

    seedStarterRecipes($company);

    expect(AutomationRule::query()->whereNotNull('recipe_key')->count())->toBe(16)
        ->and(MessageTemplate::query()->count())->toBeGreaterThanOrEqual(5);
});
