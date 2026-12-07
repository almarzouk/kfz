<?php

use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Scheduling\Actions\CreateAppointment;
use App\Models\AutomationExecution;
use App\Models\AutomationOccurrence;
use App\Models\Communication;
use App\Models\Company;
use App\Models\ServiceRecord;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

test('oil schedule tick materializes three planned executions', function () {
    Carbon::setTestNow('2027-06-01 09:00:00');

    $company = Company::factory()->create();
    createOilReminderRule($company);
    ['vehicle' => $vehicle] = createVehicleWithOilSchedule($company, '2027-07-15');

    runAutomationTick($company);

    $occurrence = AutomationOccurrence::query()
        ->where('subject_id', $vehicle->id)
        ->first();

    expect($occurrence)->not->toBeNull()
        ->and($occurrence->executions()->count())->toBe(3);

    $dates = $occurrence->executions()->orderBy('step_index')->pluck('planned_at')->map(
        fn ($at) => $at->toDateString(),
    )->all();

    expect($dates)->toBe(['2027-06-15', '2027-07-08', '2027-07-29']);

    Carbon::setTestNow();
});

test('booking converts occurrence and cancels future planned executions', function () {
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

    withTenant($company, function () use ($customer, $vehicle): void {
        $resource = WorkshopResource::factory()->create();

        app(CreateAppointment::class)->execute([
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
        ->and(
            AutomationExecution::query()
                ->where('occurrence_id', $occurrence->id)
                ->where('status', AutomationExecution::STATUS_PLANNED)
                ->count(),
        )->toBe(0)
        ->and(
            AutomationExecution::query()
                ->where('occurrence_id', $occurrence->id)
                ->where('status', AutomationExecution::STATUS_CANCELLED)
                ->where('status_reason', 'goal_met')
                ->count(),
        )->toBe(2);

    Carbon::setTestNow();
});

test('duplicate tick does not send twice', function () {
    $company = Company::factory()->create();
    createOilReminderRule($company);
    createVehicleWithOilSchedule($company, '2027-07-15');

    Carbon::setTestNow('2027-06-01 09:00:00');
    runAutomationTick($company);

    Carbon::setTestNow('2027-06-15 10:00:00');

    $execution = AutomationExecution::query()->where('step_index', 0)->firstOrFail();
    expect($execution->status)->toBe(AutomationExecution::STATUS_PLANNED);

    $first = runAutomationTick($company);
    $second = runAutomationTick($company);

    $execution->refresh();

    expect($first['dispatched'])->toBe(1)
        ->and($second['dispatched'])->toBe(0)
        ->and($execution->status)->toBe(AutomationExecution::STATUS_SENT)
        ->and(Communication::query()->where('sent_by_type', 'automation')->count())->toBe(1);

    Carbon::setTestNow();
});

test('dispatch during quiet hours waits until the next window', function () {
    Carbon::setTestNow('2027-06-15 21:00:00');

    $company = Company::factory()->create();
    createOilReminderRule($company);
    createVehicleWithOilSchedule($company, '2027-07-15');

    runAutomationTick($company);

    $execution = AutomationExecution::query()->where('step_index', 0)->firstOrFail();
    $execution->update(['planned_at' => now()]);

    expect(runAutomationTick($company)['dispatched'])->toBe(0);

    Carbon::setTestNow('2027-06-16 08:00:00');

    expect(runAutomationTick($company)['dispatched'])->toBe(1)
        ->and($execution->fresh()->status)->toBe(AutomationExecution::STATUS_SENT);

    Carbon::setTestNow();
});

test('tire change follow-up is planned at T+3d 10:00', function () {
    Carbon::setTestNow('2026-07-15 14:00:00');

    $company = Company::factory()->create();
    createTireBoltRule($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company);

    $record = withTenant($company, fn () => ServiceRecord::query()->create([
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'service_type' => ServiceType::TireChange->value,
        'performed_at' => '2026-07-15',
        'source' => ServiceRecord::SOURCE_WORK_ORDER,
    ]));

    withTenant($company, function () use ($record): void {
        ServiceRecorded::dispatch($record);
    });

    $occurrence = AutomationOccurrence::query()
        ->where('subject_id', $record->id)
        ->firstOrFail();

    $plannedAt = $occurrence->executions()->first()?->planned_at;

    expect($plannedAt?->toDateTimeString())->toBe('2026-07-18 10:00:00');

    Carbon::setTestNow();
});

test('sms step is skipped without consent', function () {
    Carbon::setTestNow('2027-07-08 10:00:00');

    $company = Company::factory()->create();
    createOilReminderRule($company);
    createVehicleWithOilSchedule($company, '2027-07-15');

    runAutomationTick($company);

    $smsExecution = AutomationExecution::query()->where('step_index', 1)->firstOrFail();

    runAutomationTick($company);

    $smsExecution->refresh();

    expect($smsExecution->status)->toBe(AutomationExecution::STATUS_SKIPPED)
        ->and($smsExecution->status_reason)->toBe('no_consent');

    Carbon::setTestNow();
});
