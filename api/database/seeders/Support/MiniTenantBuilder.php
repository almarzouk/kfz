<?php

namespace Database\Seeders\Support;

use App\Domain\Platform\Actions\ProvisionTenant;
use App\Models\Company;
use App\Models\Plan;
use App\Models\TenantProbe;
use App\Models\User;

/**
 * Creates a coherent mini-tenant for tests and local seeding.
 *
 * @return array{
 *     company: Company,
 *     owner: User,
 *     probe: TenantProbe
 * }
 */
final class MiniTenantBuilder
{
    public function create(
        string $companyName = 'Mini Werkstatt',
        string $ownerName = 'Mini Owner',
        string $email = 'mini@werkstatt.test',
        string $password = 'Password123!',
        string $planKey = 'starter',
    ): array {
        $provisioner = app(ProvisionTenant::class);

        $result = $provisioner->execute(
            companyName: $companyName,
            ownerName: $ownerName,
            email: $email,
            password: $password,
        );

        $company = $result['company'];
        $owner = $result['user'];

        if ($planKey !== 'starter') {
            $plan = Plan::query()->where('key', $planKey)->firstOrFail();
            $company->update(['plan_id' => $plan->id]);
            $company->refresh();
        }

        $probe = TenantProbe::query()->create([
            'company_id' => $company->id,
            'label' => 'mini-tenant-probe',
        ]);

        return [
            'company' => $company->fresh(),
            'owner' => $owner->fresh(),
            'probe' => $probe,
        ];
    }
}
