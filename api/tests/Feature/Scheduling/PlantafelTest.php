<?php

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

test('plantafel endpoint returns resources appointments and unscheduled tray', function () {
    assignPlan($company = Company::factory()->create(), 'professional');
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    withTenant($company, fn () => WorkshopResource::factory()->create());

    $from = now()->startOfDay()->toDateString();
    $to = now()->addDay()->toDateString();

    $this->actingAs($user)
        ->getJson("/api/v1/plantafel?from={$from}&to={$to}")
        ->assertOk()
        ->assertJsonStructure([
            'data' => ['resources', 'appointments', 'absences', 'unscheduled'],
        ]);
});

test('plantafel drag reschedule rejects overlapping appointments', function () {
    Carbon::setTestNow('2026-07-16 08:00:00');

    assignPlan($company = Company::factory()->create(), 'professional');
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    [$resource, $appointmentA, $appointmentB] = withTenant($company, function () use ($company) {
        $resource = WorkshopResource::factory()->create(['company_id' => $company->id]);
        $startsAt = now()->addDay()->setTime(10, 0);

        $appointmentA = Appointment::factory()->onResource($resource)->create([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
        ]);
        $appointmentB = Appointment::factory()->onResource($resource)->create([
            'starts_at' => $startsAt->copy()->addHours(2),
            'ends_at' => $startsAt->copy()->addHours(3),
        ]);

        return [$resource, $appointmentA, $appointmentB];
    });

    $this->actingAs($user)
        ->patchJson("/api/v1/appointments/{$appointmentB->id}", [
            'resource_id' => $resource->id,
            'starts_at' => $appointmentA->starts_at->toIso8601String(),
            'ends_at' => $appointmentA->ends_at->toIso8601String(),
        ])
        ->assertStatus(409);

    Carbon::setTestNow();
});
