<?php

namespace App\Domain\Platform\Actions;

use App\Domain\Platform\Events\TenantProvisioned;
use App\Models\Company;
use App\Models\Plan;
use App\Models\TenantCounter;
use App\Models\TenantSignup;
use App\Models\User;
use App\Support\Authorization\TenantRoleProvisioner;
use App\Support\Platform\DefaultCompanySettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProvisionTenant
{
    /**
     * @return array{company: Company, user: User}
     */
    public function execute(
        string $companyName,
        string $ownerName,
        string $email,
        string $password,
        ?string $idempotencyKey = null,
    ): array {
        if ($idempotencyKey !== null) {
            $existing = $this->findByIdempotencyKey($idempotencyKey);

            if ($existing !== null) {
                return $existing;
            }
        }

        if (User::withoutCompanyScope()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['An account with this email already exists.'],
            ]);
        }

        return DB::transaction(function () use ($companyName, $ownerName, $email, $password, $idempotencyKey): array {
            if ($idempotencyKey !== null) {
                $locked = TenantSignup::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($locked !== null) {
                    $company = $locked->company;
                    $user = $locked->owner;
                    assert($company !== null && $user !== null);

                    return ['company' => $company, 'user' => $user];
                }
            }

            $starterPlan = Plan::query()->where('key', 'starter')->first();

            $company = Company::query()->create([
                'name' => $companyName,
                'legal_name' => $companyName,
                'slug' => $this->uniqueSlug($companyName),
                'plan_id' => $starterPlan?->id,
                'billing_status' => 'trialing',
                'trial_ends_at' => now()->addDays(14),
                'email' => $email,
                'settings' => DefaultCompanySettings::base(),
            ]);

            $user = User::query()->create([
                'company_id' => $company->id,
                'name' => $ownerName,
                'email' => $email,
                'password' => $password,
                'joined_at' => now(),
            ]);

            $this->seedCounters($company);

            app(TenantRoleProvisioner::class)->seedRolesForCompany($company);
            app(TenantRoleProvisioner::class)->assignRole($user, 'owner');

            if ($idempotencyKey !== null) {
                TenantSignup::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'company_id' => $company->id,
                    'owner_user_id' => $user->id,
                ]);
            }

            TenantProvisioned::dispatch($company, $user);

            return ['company' => $company, 'user' => $user];
        });
    }

    private function uniqueSlug(string $companyName): string
    {
        $base = Str::slug($companyName);

        if ($base === '') {
            $base = 'werkstatt';
        }

        $slug = $base;
        $suffix = 1;

        while (Company::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function seedCounters(Company $company): void
    {
        foreach (DefaultCompanySettings::counterKeys() as $counterKey) {
            TenantCounter::query()->create([
                'company_id' => $company->id,
                'counter_key' => $counterKey,
                'value' => 0,
            ]);
        }
    }

    /**
     * @return array{company: Company, user: User}|null
     */
    private function findByIdempotencyKey(string $idempotencyKey): ?array
    {
        $signup = TenantSignup::query()
            ->with(['company', 'owner'])
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($signup === null || $signup->company === null || $signup->owner === null) {
            return null;
        }

        return [
            'company' => $signup->company,
            'user' => $signup->owner,
        ];
    }
}
