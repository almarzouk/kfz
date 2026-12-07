<?php

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Automation\Engine\ScheduleHorizonMaterializer;
use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\Appointment;
use App\Models\AutomationOccurrence;
use App\Models\AutomationRule;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\ServiceSchedule;
use App\Models\Vehicle;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

/**
 * @param  callable(Company): void  $activate
 */
function expectRecipeOccurrence(string $recipeKey, callable $activate): void
{
    Carbon::setTestNow('2026-07-16 10:00:00');

    $company = Company::factory()->create();
    seedStarterRecipes($company);

    withTenant($company, fn () => $activate($company));

    $rule = AutomationRule::query()->where('recipe_key', $recipeKey)->first();
    expect($rule)->not->toBeNull();

    $count = withTenant($company, fn () => AutomationOccurrence::query()->where('rule_id', $rule->id)->count());
    expect($count)->toBeGreaterThan(0, "Recipe {$recipeKey} should materialize an occurrence");

    Carbon::setTestNow();
}

function createScheduleForService(
    Company $company,
    ServiceType $serviceType,
    string $nextDueAt,
): ServiceSchedule {
    return withTenant($company, function () use ($company, $serviceType, $nextDueAt): ServiceSchedule {
        $customer = Customer::factory()->create([
            'company_id' => $company->id,
            'email' => 'recipe@example.com',
            'mobile' => '+491701234567',
        ]);

        $vehicle = Vehicle::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);

        return ServiceSchedule::query()->create([
            'company_id' => $company->id,
            'vehicle_id' => $vehicle->id,
            'service_type' => $serviceType->value,
            'last_done_at' => '2025-07-16',
            'interval_months' => 12,
            'next_due_at' => $nextDueAt,
            'source' => 'default',
        ]);
    });
}

function runScheduleMaterializer(Company $company): void
{
    withTenant($company, fn () => app(ScheduleHorizonMaterializer::class)->execute($company, now()));
}

test('R1 oil change recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R1_oil_change', function (Company $company): void {
        createScheduleForService($company, ServiceType::OilChange, '2026-08-15');
        runScheduleMaterializer($company);
    });
});

test('R2 wheel bolt recipe materializes after tire change', function () {
    expectRecipeOccurrence('R2_wheel_bolt', function (Company $company): void {
        ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

        withTenant($company, function () use ($customer, $vehicle): void {
            $record = ServiceRecord::query()->create([
                'vehicle_id' => $vehicle->id,
                'customer_id' => $customer->id,
                'service_type' => ServiceType::TireChange->value,
                'performed_at' => '2026-07-15',
                'source' => ServiceRecord::SOURCE_WORK_ORDER,
            ]);

            ServiceRecorded::dispatch($record);
        });
    });
});

test('R3 hu reminder recipe materializes for vehicles with hu due date', function () {
    expectRecipeOccurrence('R3_hu_reminder', function (Company $company): void {
        withTenant($company, function () use ($company): void {
            $customer = Customer::factory()->create(['company_id' => $company->id, 'email' => 'hu@example.com']);
            Vehicle::factory()->create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'status' => 'active',
                'next_hu_at' => '2026-08-15',
            ]);
        });

        runScheduleMaterializer($company);
    });
});

test('R4 inspection recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R4_inspection', function (Company $company): void {
        createScheduleForService($company, ServiceType::Inspection, '2026-08-06');
        runScheduleMaterializer($company);
    });
});

test('R5 season autumn recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R5_season_autumn', function (Company $company): void {
        createScheduleForService($company, ServiceType::TireChange, '2026-08-15');
        runScheduleMaterializer($company);
    });
});

test('R6 season spring recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R6_season_spring', function (Company $company): void {
        createScheduleForService($company, ServiceType::TireChange, '2026-08-06');
        runScheduleMaterializer($company);
    });
});

test('R7 brake fluid recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R7_brake_fluid', function (Company $company): void {
        createScheduleForService($company, ServiceType::BrakeFluid, '2026-08-15');
        runScheduleMaterializer($company);
    });
});

test('R8 ac service recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R8_ac_service', function (Company $company): void {
        createScheduleForService($company, ServiceType::AcService, '2026-07-30');
        runScheduleMaterializer($company);
    });
});

test('R9 battery recipe materializes on schedule tick', function () {
    expectRecipeOccurrence('R9_battery', function (Company $company): void {
        createScheduleForService($company, ServiceType::Battery, '2026-07-23');
        runScheduleMaterializer($company);
    });
});

test('R10 quote follow-up recipe materializes on overdue invoice', function () {
    expectRecipeOccurrence('R10_quote_followup', function (Company $company): void {
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $document = BillingDocument::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'type' => BillingDocumentType::Quote,
            'status' => BillingDocumentStatus::Finalized,
            'due_date' => '2026-07-01',
            'finalized_at' => now()->subDays(20),
        ]);

        app(RuleEngine::class)->handleInvoiceOverdue($document);
    });
});

test('R11 payment reminder recipe materializes on overdue invoice', function () {
    expectRecipeOccurrence('R11_payment_reminder', function (Company $company): void {
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $document = BillingDocument::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'type' => BillingDocumentType::Invoice,
            'status' => BillingDocumentStatus::Finalized,
            'due_date' => '2026-07-01',
            'finalized_at' => now()->subDays(20),
        ]);

        app(RuleEngine::class)->handleInvoiceOverdue($document);
    });
});

test('R12 review request recipe materializes after invoice paid', function () {
    expectRecipeOccurrence('R12_review_request', function (Company $company): void {
        $customer = Customer::factory()->create(['company_id' => $company->id, 'tags' => []]);
        $document = BillingDocument::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'type' => BillingDocumentType::Invoice,
            'status' => BillingDocumentStatus::Finalized,
            'finalized_at' => now(),
        ]);

        app(RuleEngine::class)->handleInvoicePaid($document);
    });
});

test('R13 inactive recipe materializes only when explicitly activated', function () {
    expectRecipeOccurrence('R13_inactive', function (Company $company): void {
        AutomationRule::query()->where('recipe_key', 'R13_inactive')->update(['is_active' => true]);
        createScheduleForService($company, ServiceType::OilChange, '2025-07-16');
        runScheduleMaterializer($company);
    });
});

test('R14 no-show recipe materializes for missed appointment', function () {
    expectRecipeOccurrence('R14_no_show', function (Company $company): void {
        $resource = WorkshopResource::factory()->create(['company_id' => $company->id]);
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $startsAt = now()->subHour();

        $appointment = Appointment::factory()
            ->forCustomer($customer)
            ->onResource($resource)
            ->create([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addHour(),
                'status' => 'geplant',
            ]);

        app(RuleEngine::class)->handleAppointmentMissed($appointment);
    });
});

test('R15 welcome recipe materializes on first finalized invoice', function () {
    expectRecipeOccurrence('R15_welcome', function (Company $company): void {
        $customer = Customer::factory()->create(['company_id' => $company->id]);
        $document = BillingDocument::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'type' => BillingDocumentType::Invoice,
            'status' => BillingDocumentStatus::Finalized,
            'finalized_at' => now(),
        ]);

        app(RuleEngine::class)->handleInvoiceFinalized($document);
    });
});

test('R16 intake upsell recipe materializes after inspection recorded', function () {
    expectRecipeOccurrence('R16_intake_upsell', function (Company $company): void {
        ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

        withTenant($company, function () use ($customer, $vehicle): void {
            $record = ServiceRecord::query()->create([
                'vehicle_id' => $vehicle->id,
                'customer_id' => $customer->id,
                'service_type' => ServiceType::Inspection->value,
                'performed_at' => '2026-07-16',
                'source' => ServiceRecord::SOURCE_WORK_ORDER,
            ]);

            ServiceRecorded::dispatch($record);
        });
    });
});
