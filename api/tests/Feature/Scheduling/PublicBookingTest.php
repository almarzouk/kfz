<?php

use App\Domain\Scheduling\Actions\BookAppointment;
use App\Domain\Scheduling\Exceptions\AppointmentConflictException;
use App\Models\AutomationOccurrence;
use App\Models\BookableService;
use App\Models\Company;
use App\Models\Customer;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

test('concurrent booking on last slot returns 409 for second client', function () {
    Carbon::setTestNow('2026-07-20 08:00:00');

    $company = Company::factory()->create(['slug' => 'meyer']);
    $resource = withTenant($company, fn () => WorkshopResource::factory()->create(['capacity' => 1]));
    $service = withTenant($company, fn () => BookableService::factory()->create([
        'duration_minutes' => 60,
        'lead_time_hours' => 0,
    ]));
    $customer = withTenant($company, fn () => Customer::factory()->create());
    $startsAt = now()->addDay()->setTime(10, 0)->toIso8601String();

    withTenant($company, function () use ($company, $service, $resource, $customer, $startsAt): void {
        app(BookAppointment::class)->execute($company, [
            'bookable_service_id' => $service->id,
            'starts_at' => $startsAt,
            'resource_id' => $resource->id,
            'customer_id' => $customer->id,
            'source' => 'public',
        ]);
    });

    expect(fn () => withTenant($company, function () use ($company, $service, $resource, $customer, $startsAt): void {
        app(BookAppointment::class)->execute($company, [
            'bookable_service_id' => $service->id,
            'starts_at' => $startsAt,
            'resource_id' => $resource->id,
            'customer_id' => $customer->id,
            'source' => 'public',
        ]);
    }))->toThrow(AppointmentConflictException::class);
});

test('public booking page is disabled when tenant turns off public booking', function () {
    $company = Company::factory()->create([
        'slug' => 'hidden-booking',
        'settings' => ['booking' => ['public_enabled' => false]],
    ]);

    $this->getJson('/api/v1/public/booking/'.$company->slug)
        ->assertNotFound();
});

test('booking from reminder deep link stamps automation occurrence', function () {
    Carbon::setTestNow('2027-06-20 10:00:00');

    $company = Company::factory()->create();
    createOilReminderRule($company);
    ['customer' => $customer, 'vehicle' => $vehicle] = createVehicleWithOilSchedule($company, '2027-07-15');
    runAutomationTick($company);

    $occurrence = AutomationOccurrence::query()->where('subject_id', $vehicle->id)->firstOrFail();
    $resource = withTenant($company, fn () => WorkshopResource::factory()->create());
    $service = withTenant($company, fn () => BookableService::factory()->create([
        'service_type' => 'oil_change',
        'lead_time_hours' => 0,
    ]));

    $appointment = withTenant($company, fn () => app(BookAppointment::class)->execute($company, [
        'bookable_service_id' => $service->id,
        'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
        'resource_id' => $resource->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'source' => 'public',
        'automation_occurrence_id' => $occurrence->id,
    ]));

    expect($appointment->automation_occurrence_id)->toBe($occurrence->id);
    expect($occurrence->fresh()->status)->toBe(AutomationOccurrence::STATUS_CONVERTED);
});
