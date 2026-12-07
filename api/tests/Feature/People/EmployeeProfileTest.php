<?php

use App\Domain\People\Events\QualificationExpiring;
use App\Domain\People\Jobs\ScanExpiringQualifications;
use App\Models\Company;
use App\Models\EmployeeProfile;
use App\Models\EmployeeQualification;
use App\Models\User;
use App\Notifications\QualificationExpiringNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function createPeopleActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

function fakeGotenbergBadgePdf(): void
{
    Http::fake([
        '*' => Http::response(
            '%PDF-1.4 fake badge',
            200,
            ['Content-Type' => 'application/pdf'],
        ),
    ]);
}

test('employee profiles can be listed and created', function () {
    $company = Company::factory()->create();
    $user = createPeopleActor($company);

    $this->actingAs($user)
        ->postJson('/api/v1/employees', [
            'first_name' => 'Max',
            'last_name' => 'Meier',
            'weekly_hours' => 40,
            'color' => '#4c4ee0',
        ])
        ->assertCreated()
        ->assertJsonPath('data.display_name', 'Max Meier')
        ->assertJsonPath('data.has_badge', true);

    $this->actingAs($user)
        ->getJson('/api/v1/employees')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('employee profile can be created with contact data and login account', function () {
    $company = Company::factory()->create();
    $user = createPeopleActor($company);

    $this->actingAs($user)
        ->postJson('/api/v1/employees', [
            'first_name' => 'Anna',
            'last_name' => 'Schmidt',
            'phone' => '0721 123456',
            'address' => [
                'street' => 'Hauptstraße 12',
                'postal_code' => '76133',
                'city' => 'Karlsruhe',
            ],
            'weekly_hours' => 38,
            'employment_start' => '2026-01-15',
            'color' => '#10b981',
            'pin' => '4321',
            'account' => [
                'email' => 'anna.schmidt@werkstatt.test',
                'password' => 'secure-pass',
                'role' => 'mechanic',
            ],
        ])
        ->assertCreated()
        ->assertJsonPath('data.display_name', 'Anna Schmidt')
        ->assertJsonPath('data.user_email', 'anna.schmidt@werkstatt.test')
        ->assertJsonPath('data.phone', '0721 123456')
        ->assertJsonPath('data.address.city', 'Karlsruhe')
        ->assertJsonPath('data.has_pin', true);

    expect(User::withoutCompanyScope()->where('email', 'anna.schmidt@werkstatt.test')->exists())->toBeTrue();
});

test('qualifications can be added with expiry status', function () {
    $company = Company::factory()->create();
    $user = createPeopleActor($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/employees/{$employee->id}/qualifications", [
            'type' => 'au_berechtigung',
            'label' => 'AU-Berechtigung',
            'expires_at' => now()->addDays(10)->toDateString(),
        ])
        ->assertCreated()
        ->assertJsonPath('data.expiry_status', 'critical');
});

test('employee pin can be set and badge pdf renders', function () {
    fakeGotenbergBadgePdf();

    $company = Company::factory()->create();
    $user = createPeopleActor($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'badge_token' => 'badgeToken1234567890',
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/employees/{$employee->id}/pin", ['pin' => '1234'])
        ->assertOk()
        ->assertJsonPath('data.has_pin', true);

    $this->actingAs($user)
        ->get("/api/v1/employees/{$employee->id}/badge.pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('availabilities can be created and listed for calendar overlay', function () {
    $company = Company::factory()->create();
    $user = createPeopleActor($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
    ]));

    $starts = now()->addDays(2)->toDateString();
    $ends = now()->addDays(4)->toDateString();

    $this->actingAs($user)
        ->postJson('/api/v1/availabilities', [
            'employee_id' => $employee->id,
            'kind' => 'vacation',
            'starts_on' => $starts,
            'ends_on' => $ends,
            'note' => 'Urlaub',
        ])
        ->assertCreated()
        ->assertJsonPath('data.kind_label', 'Urlaub');

    $from = now()->toDateString();
    $to = now()->addDays(7)->toDateString();

    $this->actingAs($user)
        ->getJson("/api/v1/availabilities?from={$from}&to={$to}&absences_only=1")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('qualification expiring in 14 days generates notification with frozen time', function () {
    Event::fake([QualificationExpiring::class]);
    Notification::fake();

    Carbon::setTestNow('2026-07-01 08:00:00');

    $company = Company::factory()->create();
    $owner = createPeopleActor($company, 'owner');

    withTenant($company, function () use ($company): void {
        $employee = EmployeeProfile::factory()->create(['company_id' => $company->id]);

        EmployeeQualification::factory()
            ->forEmployee($employee)
            ->create([
                'expires_at' => '2026-07-15',
                'label' => 'Klimaschein',
            ]);
    });

    app(ScanExpiringQualifications::class)->run(Carbon::parse('2026-07-01'));

    Event::assertDispatched(QualificationExpiring::class, function (QualificationExpiring $event): bool {
        return $event->daysUntilExpiry === 14
            && $event->qualification->label === 'Klimaschein';
    });

    Notification::assertSentTo(
        $owner,
        QualificationExpiringNotification::class,
        function (QualificationExpiringNotification $notification): bool {
            return $notification->daysUntilExpiry === 14
                && $notification->qualification->label === 'Klimaschein';
        },
    );

    Carbon::setTestNow();
});

test('mechanic cannot manage employees', function () {
    $company = Company::factory()->create();
    $mechanic = createPeopleActor($company, 'mechanic');

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
    ]));

    $this->actingAs($mechanic)
        ->getJson('/api/v1/employees')
        ->assertForbidden();

    $this->actingAs($mechanic)
        ->postJson('/api/v1/employees', [
            'first_name' => 'Neu',
            'last_name' => 'Person',
        ])
        ->assertForbidden();

    $this->actingAs($mechanic)
        ->postJson("/api/v1/employees/{$employee->id}/pin", ['pin' => '1234'])
        ->assertForbidden();
});
