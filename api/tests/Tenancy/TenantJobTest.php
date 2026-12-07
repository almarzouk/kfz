<?php

use App\Jobs\CountTenantProbesJob;
use App\Models\TenantProbe;
use Illuminate\Support\Str;

test('tenant job restores tenant context for queries', function () {
    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->count(2)->create([
        'company_id' => $companyA->id,
    ]));

    withTenant($companyB, fn () => TenantProbe::factory()->create([
        'company_id' => $companyB->id,
    ]));

    $resultKey = 'tenant-probe-count-'.Str::uuid()->toString();

    CountTenantProbesJob::dispatchSync($companyA->id, $resultKey);

    expect(cache()->get($resultKey))->toBe(2);
});

test('tenant job scopes to the serialized company id', function () {
    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->count(3)->create([
        'company_id' => $companyA->id,
    ]));

    withTenant($companyB, fn () => TenantProbe::factory()->count(1)->create([
        'company_id' => $companyB->id,
    ]));

    $resultKey = 'tenant-probe-count-'.Str::uuid()->toString();

    CountTenantProbesJob::dispatchSync($companyB->id, $resultKey);

    expect(cache()->get($resultKey))->toBe(1);
});
