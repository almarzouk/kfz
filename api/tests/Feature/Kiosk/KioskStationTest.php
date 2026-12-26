<?php

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Models\Company;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;

function createKioskOwner(Company $company): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    return $user;
}

function pairKioskStation(Company $company, string $name = 'Werkstatt Tablet'): array
{
    $owner = createKioskOwner($company);

    $created = test()
        ->actingAs($owner)
        ->postJson('/api/v1/kiosk/stations', ['name' => $name])
        ->assertCreated()
        ->json('data');

    $paired = test()
        ->postJson('/api/v1/kiosk/pair', ['pairing_code' => $created['pairing_code']])
        ->assertOk()
        ->json('data');

    return [
        'owner' => $owner,
        'station' => $created['station'],
        'station_token' => $paired['station_token'],
        'pairing_code' => $created['pairing_code'],
    ];
}

test('kiosk pairing flow exchanges code for station token', function () {
    $company = Company::factory()->create();
    $owner = createKioskOwner($company);

    $response = $this->actingAs($owner)
        ->postJson('/api/v1/kiosk/stations', ['name' => 'Hebebühne Tablet'])
        ->assertCreated();

    $pairingCode = $response->json('data.pairing_code');
    expect($pairingCode)->toHaveLength(8);

    $paired = $this->postJson('/api/v1/kiosk/pair', ['pairing_code' => $pairingCode])
        ->assertOk()
        ->json('data');

    expect($paired['station_token'])->toHaveLength(64);

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->getJson('/api/v1/kiosk/session')
        ->assertOk()
        ->assertJsonPath('data.station.name', 'Hebebühne Tablet');
});

test('kiosk clock action records attendance for identified employee', function () {
    $company = Company::factory()->create();
    $paired = pairKioskStation($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'badge_token' => 'employeeBadgeToken1234',
    ]));

    $started = microtime(true);

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->postJson('/api/v1/kiosk/actions', [
            'employee_id' => $employee->id,
            'action' => 'kommen',
        ])
        ->assertOk()
        ->assertJsonPath('data.action', 'kommen');

    expect(microtime(true) - $started)->toBeLessThan(2);

    withTenant($company, function () use ($employee): void {
        $entry = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Attendance)
            ->first();

        expect($entry)->not->toBeNull();
        expect($entry?->source)->toBe(TimeEntrySource::Kiosk);
    });
});

test('offline kiosk events sync with original timestamps', function () {
    $company = Company::factory()->create();
    $paired = pairKioskStation($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'badge_token' => 'offlineBadgeToken12345',
    ]));

    $occurredAt = Carbon::parse('2026-07-16 06:00:00');

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->postJson('/api/v1/kiosk/events/sync', [
            'events' => [
                [
                    'client_event_id' => 'offline-event-1',
                    'action' => 'kommen',
                    'employee_id' => $employee->id,
                    'occurred_at' => $occurredAt->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.0.status', 'synced');

    withTenant($company, function () use ($employee, $occurredAt): void {
        $entry = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Attendance)
            ->first();

        expect($entry?->started_at?->toIso8601String())->toBe($occurredAt->toIso8601String());
    });

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->postJson('/api/v1/kiosk/events/sync', [
            'events' => [
                [
                    'client_event_id' => 'offline-event-1',
                    'action' => 'kommen',
                    'employee_id' => $employee->id,
                    'occurred_at' => $occurredAt->copy()->addHours(8)->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.0.status', 'duplicate');
});

test('revoked kiosk station is locked out immediately', function () {
    $company = Company::factory()->create();
    $paired = pairKioskStation($company);
    $owner = $paired['owner'];

    $stationId = $paired['station']['id'];

    $this->actingAs($owner)
        ->postJson('/api/v1/kiosk/stations/'.$stationId.'/revoke')
        ->assertOk()
        ->assertJsonPath('data.revoked_at', fn ($value) => $value !== null);

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->getJson('/api/v1/kiosk/session')
        ->assertUnauthorized();
});

test('kiosk can start work timer on work order', function () {
    $company = Company::factory()->create();
    $paired = pairKioskStation($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'badge_token' => 'workBadgeToken1234567',
    ]));

    $order = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
    ]));

    $this->withHeader('Authorization', 'Bearer '.$paired['station_token'])
        ->postJson('/api/v1/kiosk/actions', [
            'employee_id' => $employee->id,
            'action' => 'work_start',
            'work_order_id' => $order->id,
        ])
        ->assertOk()
        ->assertJsonPath('data.entry.work_order_id', $order->id);
});

test('the station list opens with the session of the staff web app', function () {
    $company = Company::factory()->create();
    $owner = createKioskOwner($company);

    $this->sanctumCsrf()
        ->withHeaders(['Origin' => 'http://localhost:3000'])
        ->postJson('/api/v1/auth/login', ['email' => $owner->email, 'password' => 'password'])
        ->assertOk();
    // Only the cookie may carry the login into the next request.
    $this->app['auth']->forgetGuards();

    $this->getJson('/api/v1/kiosk/stations')->assertOk()->assertJsonPath('data', []);
});
