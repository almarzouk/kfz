<?php

use App\Domain\Platform\Actions\ProvisionTenant;
use App\Models\UsageMetric;
use Database\Seeders\Support\MiniTenantBuilder;
use Spatie\Permission\PermissionRegistrar;

test('mini tenant builder creates coherent tenant fixture', function () {
    $result = app(MiniTenantBuilder::class)->create(
        companyName: 'Coherent Werkstatt',
        ownerName: 'Coherent Owner',
        email: 'coherent@werkstatt.test',
    );

    /** @var PermissionRegistrar $registrar */
    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($result['company']->id);

    expect($result['company']->plan_id)->not->toBeNull()
        ->and($result['owner']->company_id)->toBe($result['company']->id)
        ->and($result['probe']->company_id)->toBe($result['company']->id)
        ->and($result['owner']->hasRole('owner'))->toBeTrue();
});

test('tenant provisioning records active_users usage metric', function () {
    $result = app(ProvisionTenant::class)->execute(
        companyName: 'Usage Metric Werkstatt',
        ownerName: 'Usage Owner',
        email: 'usage@werkstatt.test',
        password: 'Password123!',
    );

    $metric = UsageMetric::query()
        ->where('company_id', $result['company']->id)
        ->where('metric', 'active_users')
        ->first();

    expect($metric)->not->toBeNull()
        ->and($metric->value)->toBe(1);
});
