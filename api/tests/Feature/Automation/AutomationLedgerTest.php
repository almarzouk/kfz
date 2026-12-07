<?php

use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Billing\Payments\RecordPayment;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Scheduling\Actions\CreateAppointment;
use App\Domain\Scheduling\Actions\LinkAppointmentWorkOrder;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\RevenueAttribution;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

test('paid invoice from converted occurrence attributes revenue exactly once', function () {
    Carbon::setTestNow('2027-06-20 10:00:00');

    $company = Company::factory()->create();
    createOilReminderRule($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company, '2027-07-15');

    runAutomationTick($company);

    $occurrence = AutomationOccurrence::query()->where('subject_id', $vehicle->id)->firstOrFail();

    $occurrence->executions()->where('step_index', 0)->update([
        'status' => AutomationExecution::STATUS_SENT,
        'executed_at' => now(),
    ]);

    $appointment = withTenant($company, function () use ($customer, $vehicle) {
        $resource = WorkshopResource::factory()->create();

        return app(CreateAppointment::class)->execute([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'service_type' => ServiceType::OilChange->value,
            'starts_at' => now()->addDay()->setTime(10, 0)->toIso8601String(),
            'ends_at' => now()->addDay()->setTime(11, 0)->toIso8601String(),
            'title' => 'Ölwechsel',
            'resource_id' => $resource->id,
        ]);
    });

    $occurrence->refresh();
    expect($occurrence->status)->toBe(AutomationOccurrence::STATUS_CONVERTED)
        ->and($appointment->automation_occurrence_id)->toBe($occurrence->id);

    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
    ]));

    withTenant($company, fn () => app(LinkAppointmentWorkOrder::class)->execute($appointment, $workOrder));

    $invoice = withTenant($company, function () use ($company, $customer, $vehicle, $workOrder) {
        return BillingDocument::query()->create([
            'company_id' => $company->id,
            'type' => 'invoice',
            'status' => BillingDocumentStatus::Finalized->value,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'work_order_id' => $workOrder->id,
            'number' => 'RE-2027-001',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'totals' => ['net_cents' => 12500, 'gross_cents' => 14875],
            'finalized_at' => now(),
        ]);
    });

    $owner = User::factory()->create(['company_id' => $company->id]);

    withTenant($company, fn () => app(RecordPayment::class)->execute($invoice, [
        'method' => 'ueberweisung',
        'amount_cents' => 14875,
        'paid_at' => now()->toDateString(),
    ], $owner));

    expect(RevenueAttribution::query()->count())->toBe(1)
        ->and(RevenueAttribution::query()->first()?->amount_cents)->toBe(12500)
        ->and($occurrence->fresh()->attributed_revenue_cents)->toBe(12500);

    withTenant($company, fn () => app(RecordPayment::class)->execute($invoice->fresh(['payments']), [
        'method' => 'ueberweisung',
        'amount_cents' => 1,
        'paid_at' => now()->toDateString(),
    ], $owner));

    expect(RevenueAttribution::query()->count())->toBe(1);

    Carbon::setTestNow();
});

test('ledger lists skipped execution with reason', function () {
    Carbon::setTestNow('2027-07-08 10:00:00');

    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    createOilReminderRule($company);
    createVehicleWithOilSchedule($company, '2027-07-15');
    runAutomationTick($company);

    runAutomationTick($company);

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/automation/ledger?status=skipped')->assertOk();

    expect($response->json('data.0.status'))->toBe('skipped')
        ->and($response->json('data.0.status_reason'))->toBe('no_consent');

    Carbon::setTestNow();
});

test('ledger entry includes rendered message for sent email', function () {
    Carbon::setTestNow('2026-07-18 10:00:00');

    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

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

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/automation/ledger?status=sent')->assertOk();

    expect($response->json('data.0.rendered_message.body'))->toBeString()
        ->and($response->json('data.0.rendered_message.body'))->not->toBe('');

    Carbon::setTestNow();
});
