<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function createCustomerActor(Company $company, string $role = 'office'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('customers index requires customers.view permission', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);

    $this->actingAs($user)
        ->getJson('/api/v1/customers')
        ->assertForbidden();
});

test('customers index returns paginated customers', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'office');

    withTenant($company, function () use ($company): void {
        Customer::factory()->count(3)->create(['company_id' => $company->id]);
    });

    $this->actingAs($user)
        ->getJson('/api/v1/customers')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'display_name', 'type', 'email']],
            'links',
            'meta',
        ]);
});

test('customer can be created with duplicate phone warning', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'office');

    withTenant($company, function () use ($company): void {
        Customer::factory()->private()->create([
            'company_id' => $company->id,
            'phone' => '030 1234567',
            'first_name' => 'Existing',
            'last_name' => 'Customer',
        ]);
    });

    $this->actingAs($user);

    $response = $this->postJson('/api/v1/customers', [
        'type' => 'private',
        'first_name' => 'New',
        'last_name' => 'Person',
        'phone' => '030-1234567',
    ])->assertCreated();

    expect($response->json('data.first_name'))->toBe('New')
        ->and($response->json('meta.duplicate_warnings'))->toHaveCount(1)
        ->and($response->json('meta.duplicate_warnings.0.display_name'))->toContain('Existing');
});

test('customer update and delete write audit rows', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'owner');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Audit',
            'last_name' => 'Target',
        ]);
    });

    $this->actingAs($user);

    $this->patchJson("/api/v1/customers/{$customer->id}", [
        'first_name' => 'Updated',
    ])->assertOk();

    $this->deleteJson("/api/v1/customers/{$customer->id}")
        ->assertNoContent();

    $actions = AuditLog::query()
        ->where('subject_id', $customer->id)
        ->orderBy('created_at')
        ->pluck('action')
        ->all();

    expect($actions)->toContain('created', 'updated', 'deleted');
});

test('merge re-parents vehicles and work orders', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'manager');

    [$source, $target, $vehicle, $order] = withTenant($company, function () use ($company) {
        $source = Customer::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Source',
            'last_name' => 'Customer',
            'tags' => ['vip'],
            'notes' => 'Source notes',
        ]);
        $target = Customer::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Target',
            'last_name' => 'Customer',
            'tags' => ['fleet'],
            'notes' => 'Target notes',
        ]);
        $vehicle = Vehicle::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $source->id,
            'plate' => 'B-AB 1234',
        ]);
        $order = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $source->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-00001',
        ]);

        return [$source, $target, $vehicle, $order];
    });

    $this->actingAs($user)
        ->postJson('/api/v1/customers/merge', [
            'source_id' => $source->id,
            'target_id' => $target->id,
        ])
        ->assertOk()
        ->assertJsonPath('data.id', $target->id);

    withTenant($company, function () use ($source, $target, $vehicle, $order): void {
        expect(Customer::withTrashed()->find($source->id)?->trashed())->toBeTrue();

        $vehicle->refresh();
        $order->refresh();
        $target->refresh();

        expect($vehicle->customer_id)->toBe($target->id)
            ->and($order->customer_id)->toBe($target->id)
            ->and($target->tags)->toContain('vip', 'fleet')
            ->and($target->notes)->toContain('Source notes')
            ->and($target->notes)->toContain('Target notes');
    });
});

test('customer from another tenant is not accessible', function () {
    ['companyA' => $companyA, 'companyB' => $companyB, 'userB' => $userB] = createTenantPair();

    $customer = withTenant($companyA, function () use ($companyA) {
        return Customer::factory()->create(['company_id' => $companyA->id]);
    });

    seedTenantRoles($companyB);
    assignTenantRole($userB, 'owner');

    $this->actingAs($userB)
        ->getJson("/api/v1/customers/{$customer->id}")
        ->assertNotFound();
});

test('customer search finds matches by name', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'office');

    withTenant($company, function () use ($company): void {
        Customer::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Helmut',
            'last_name' => 'Schmidt',
        ]);
        Customer::factory()->create([
            'company_id' => $company->id,
            'first_name' => 'Anna',
            'last_name' => 'Meyer',
        ]);
    });

    $this->actingAs($user)
        ->getJson('/api/v1/customers?q=Schmidt')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.last_name', 'Schmidt');
});

test('customer archive sets archived_at', function () {
    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'manager');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create(['company_id' => $company->id]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/customers/{$customer->id}/archive")
        ->assertOk()
        ->assertJsonPath('data.archived_at', fn ($value) => $value !== null);
});

test('customer search on 50k rows completes under 300ms on postgres', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    $company = Company::factory()->create();
    $user = createCustomerActor($company, 'office');

    withTenant($company, function () use ($company): void {
        $rows = [];
        $now = now();

        for ($i = 0; $i < 50_000; $i++) {
            $rows[] = [
                'id' => (string) Str::uuid7(),
                'company_id' => $company->id,
                'type' => 'private',
                'first_name' => 'Search',
                'last_name' => 'Fixture'.$i,
                'email' => "fixture{$i}@example.com",
                'phone' => null,
                'mobile' => null,
                'tags' => '[]',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) >= 500) {
                Customer::query()->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            Customer::query()->insert($rows);
        }

        Customer::query()->create([
            'company_id' => $company->id,
            'type' => 'private',
            'first_name' => 'Unique',
            'last_name' => 'Needle',
        ]);
    });

    $this->actingAs($user);

    $started = microtime(true);

    $this->getJson('/api/v1/customers?q=Needle&per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $elapsedMs = (microtime(true) - $started) * 1000;

    expect($elapsedMs)->toBeLessThan(300);
});
