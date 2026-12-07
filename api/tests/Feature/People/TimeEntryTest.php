<?php

use App\Domain\People\States\TimeEntryKind;
use App\Models\Company;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;

function createTimeActor(Company $company, string $role = 'mechanic'): array
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'user_id' => $user->id,
    ]));

    return ['user' => $user, 'employee' => $employee];
}

function createTimeOwner(Company $company): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    return $user;
}

test('starting a second work timer auto-stops the first', function () {
    $company = Company::factory()->create();
    ['user' => $user, 'employee' => $employee] = createTimeActor($company);

    $orders = withTenant($company, fn () => [
        WorkOrder::factory()->create(['company_id' => $company->id]),
        WorkOrder::factory()->create(['company_id' => $company->id]),
    ]);

    $firstStarted = Carbon::parse('2026-07-15 08:00:00');
    Carbon::setTestNow($firstStarted);

    $this->actingAs($user)
        ->postJson('/api/v1/time-entries/work/start', ['work_order_id' => $orders[0]->id])
        ->assertCreated()
        ->assertJsonPath('data.work_order_id', $orders[0]->id)
        ->assertJsonPath('data.is_running', true);

    Carbon::setTestNow($firstStarted->copy()->addHour());

    $this->actingAs($user)
        ->postJson('/api/v1/time-entries/work/start', ['work_order_id' => $orders[1]->id])
        ->assertCreated()
        ->assertJsonPath('data.work_order_id', $orders[1]->id);

    withTenant($company, function () use ($employee, $orders): void {
        $entries = TimeEntry::query()
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Work)
            ->orderBy('started_at')
            ->get();

        expect($entries)->toHaveCount(2);
        expect($entries[0]->work_order_id)->toBe($orders[0]->id);
        expect($entries[0]->ended_at)->not->toBeNull();
        expect($entries[1]->work_order_id)->toBe($orders[1]->id);
        expect($entries[1]->ended_at)->toBeNull();
    });

    Carbon::setTestNow();
});

test('timesheet warns when more than six hours pass without break', function () {
    $company = Company::factory()->create();
    $owner = createTimeOwner($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
        'weekly_hours' => 40,
    ]));

    withTenant($company, function () use ($employee): void {
        $day = Carbon::parse('2026-07-10 07:00:00');

        TimeEntry::factory()->attendance()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'started_at' => $day,
            'ended_at' => $day->copy()->addHours(7),
        ]);
    });

    $this->actingAs($owner)
        ->getJson('/api/v1/time-entries/timesheet?employee_id='.$employee->id.'&month=2026-07')
        ->assertOk()
        ->assertJsonPath('data.warnings.0.code', 'missing_break')
        ->assertJsonPath('data.warnings.0.date', '2026-07-10');
});

test('csv export sums match entry durations to the minute', function () {
    $company = Company::factory()->create();
    $owner = createTimeOwner($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
    ]));

    $order = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
    ]));

    withTenant($company, function () use ($employee, $order): void {
        TimeEntry::factory()->work()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'work_order_id' => $order->id,
            'started_at' => Carbon::parse('2026-07-05 09:00:00'),
            'ended_at' => Carbon::parse('2026-07-05 10:30:00'),
        ]);

        TimeEntry::factory()->attendance()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'started_at' => Carbon::parse('2026-07-05 08:00:00'),
            'ended_at' => Carbon::parse('2026-07-05 17:00:00'),
        ]);
    });

    $response = $this->actingAs($owner)
        ->get('/api/v1/time-entries/export.csv?employee_id='.$employee->id.'&month=2026-07');

    $response->assertOk();

    $content = $response->streamedContent();

    $lines = array_values(array_filter(explode("\n", trim((string) $content))));
    expect($lines)->toHaveCount(3);

    $csvMinutes = 0;

    foreach (array_slice($lines, 1) as $line) {
        $columns = str_getcsv($line, ';');
        $csvMinutes += (int) ($columns[4] ?? 0);
    }

    $timesheet = $this->actingAs($owner)
        ->getJson('/api/v1/time-entries/timesheet?employee_id='.$employee->id.'&month=2026-07')
        ->assertOk()
        ->json('data.totals.all');

    expect($csvMinutes)->toBe($timesheet);
});

test('time corrections keep the original entry and link adjusted_from chain', function () {
    $company = Company::factory()->create();
    $owner = createTimeOwner($company);

    $employee = withTenant($company, fn () => EmployeeProfile::factory()->create([
        'company_id' => $company->id,
    ]));

    $original = withTenant($company, fn () => TimeEntry::factory()->work()->create([
        'company_id' => $employee->company_id,
        'employee_id' => $employee->id,
        'started_at' => Carbon::parse('2026-07-12 09:00:00'),
        'ended_at' => Carbon::parse('2026-07-12 10:00:00'),
    ]));

    $this->actingAs($owner)
        ->postJson('/api/v1/time-entries/'.$original->id.'/correct', [
            'started_at' => '2026-07-12T09:15:00+00:00',
            'ended_at' => '2026-07-12T10:30:00+00:00',
            'adjustment_note' => 'Verspäteter Start erfasst.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.adjusted_from_id', $original->id)
        ->assertJsonPath('data.duration_seconds', 4500);

    withTenant($company, function () use ($original): void {
        $original->refresh();
        expect($original->ended_at?->toIso8601String())->toBe(Carbon::parse('2026-07-12 10:00:00')->toIso8601String());

        $correction = TimeEntry::query()->where('adjusted_from_id', $original->id)->first();
        expect($correction)->not->toBeNull();
        expect($correction?->adjustment_note)->toBe('Verspäteter Start erfasst.');
    });
});

test('mechanic can track time but cannot view team timesheet', function () {
    $company = Company::factory()->create();
    ['user' => $mechanic, 'employee' => $employee] = createTimeActor($company, 'mechanic');

    $this->actingAs($mechanic)
        ->getJson('/api/v1/time-entries/timesheet?employee_id='.$employee->id.'&month=2026-07')
        ->assertForbidden();

    $this->actingAs($mechanic)
        ->getJson('/api/v1/time-entries/running')
        ->assertOk();
});
