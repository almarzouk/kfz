<?php

namespace Database\Seeders;

use App\Domain\Automation\Seeders\SeedStarterRecipes;
use App\Domain\Platform\Actions\ProvisionTenant;
use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Models\Company;
use App\Models\MessageTemplate;
use App\Models\Plan;
use App\Models\User;
use App\Support\Auth\LoginRateLimiter;
use App\Support\Authorization\TenantRoleProvisioner;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Laravel\Pennant\Feature;

/**
 * Seeds one-click dev logins for every default tenant role.
 *
 * Password for all accounts: Password123!
 */
final class DevAccountsSeeder extends Seeder
{
    public const DEV_PASSWORD = 'Password123!';

    /** @var array<string, array{label: string, name: string, role: string}> */
    public const ACCOUNTS = [
        'demo@zunfta.de' => [
            'label' => 'Owner',
            'name' => 'Max Mustermann',
            'role' => 'owner',
        ],
        'manager@zunfta.de' => [
            'label' => 'Manager',
            'name' => 'Lisa Weber',
            'role' => 'manager',
        ],
        'berater@zunfta.de' => [
            'label' => 'Serviceberater',
            'name' => 'Tom Richter',
            'role' => 'service_advisor',
        ],
        'mechanic@zunfta.de' => [
            'label' => 'Mechaniker',
            'name' => 'Kai Hoffmann',
            'role' => 'mechanic',
        ],
        'office@zunfta.de' => [
            'label' => 'Büro',
            'name' => 'Sara Klein',
            'role' => 'office',
        ],
    ];

    public function run(): void
    {
        $ownerEmail = 'demo@zunfta.de';
        $company = $this->resolveCompany($ownerEmail);
        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            app(SeedStarterRecipes::class)->execute($company);

            Artisan::call('plans:sync');

            $professional = Plan::query()->where('key', 'professional')->first();
            if ($professional !== null) {
                $company->forceFill([
                    'plan_id' => $professional->id,
                    'billing_status' => BillingStatus::TRIALING,
                    'trial_ends_at' => now()->addDays(30),
                    'suspended_at' => null,
                ])->save();
            }

            foreach (FeatureCatalog::keys() as $feature) {
                Feature::for($company)->forget($feature);
            }
            FeatureCache::forget($company);

            MessageTemplate::query()->firstOrCreate(
                ['company_id' => $company->id, 'key' => 'inspection_reminder_21', 'channel' => 'email'],
                [
                    'subject' => 'Inspektion fällig — {{vehicle.plate}}',
                    'body' => 'Guten Tag {{customer.name}}, Inspektion für {{vehicle.plate}} am {{due_date}}. {{booking_link}}',
                    'is_recipe_default' => false,
                ],
            );
            MessageTemplate::query()->firstOrCreate(
                ['company_id' => $company->id, 'key' => 'inspection_reminder_3', 'channel' => 'sms'],
                [
                    'subject' => null,
                    'body' => '{{workshop.name}}: Inspektion für {{vehicle.plate}} in 3 Tagen.',
                    'is_recipe_default' => false,
                ],
            );
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }

        $provisioner = app(TenantRoleProvisioner::class);
        $provisioner->seedRolesForCompany($company);

        foreach (self::ACCOUNTS as $email => $account) {
            $user = User::withoutCompanyScope()->where('email', $email)->first();

            if ($user === null) {
                $user = User::query()->create([
                    'company_id' => $company->id,
                    'name' => $account['name'],
                    'email' => $email,
                    'password' => self::DEV_PASSWORD,
                    'joined_at' => now(),
                ]);
            } else {
                $user->update([
                    'company_id' => $company->id,
                    'name' => $account['name'],
                    'password' => self::DEV_PASSWORD,
                ]);
            }

            $user->syncRoles([]);
            $provisioner->assignRole($user->fresh() ?? $user, $account['role']);

            app(LoginRateLimiter::class)->clear($email);
        }
    }

    private function resolveCompany(string $ownerEmail): Company
    {
        $existingOwner = User::withoutCompanyScope()->where('email', $ownerEmail)->first();

        if ($existingOwner !== null) {
            return Company::query()->findOrFail($existingOwner->company_id);
        }

        $result = app(ProvisionTenant::class)->execute(
            companyName: 'Zunfta',
            ownerName: self::ACCOUNTS[$ownerEmail]['name'],
            email: $ownerEmail,
            password: self::DEV_PASSWORD,
        );

        return $result['company'];
    }
}
