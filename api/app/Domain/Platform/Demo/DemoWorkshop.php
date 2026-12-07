<?php

namespace App\Domain\Platform\Demo;

use App\Domain\Platform\Actions\ProvisionTenant;
use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Models\Company;
use App\Models\EmployeeProfile;
use App\Models\Plan;
use App\Models\User;
use App\Support\Auth\LoginRateLimiter;
use App\Support\Authorization\TenantRoleProvisioner;
use App\Support\Platform\OnboardingChecklist;
use App\Support\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Provisions the demo workshop tenant, one staff login per default role and
 * the read-only demo login. Idempotent: existing accounts keep their password
 * unless the corresponding environment variable is set.
 */
final class DemoWorkshop
{
    public const SLUG = 'kfz-demo';

    public const SOURCE = 'kfz_demo';

    /** @var Closure(string): void */
    private Closure $report;

    public function __construct(
        private readonly ProvisionTenant $provisionTenant,
        private readonly TenantRoleProvisioner $roleProvisioner,
        private readonly DemoWorkshopData $data,
    ) {
        $this->report = static function (string $line): void {};
    }

    /** @param Closure(string): void $report */
    public function reportUsing(Closure $report): self
    {
        $this->report = $report;

        return $this;
    }

    public static function enabled(): bool
    {
        return (bool) config('kfz_demo.seed_enabled', false);
    }

    public static function find(): ?Company
    {
        return Company::query()->where('slug', self::SLUG)->first();
    }

    /** Seed accounts and (when missing) the demo data. Safe to run repeatedly. */
    public function seed(): Company
    {
        $company = $this->ensureAccounts();

        $this->withTenant($company, function () use ($company): void {
            if ($this->data->isSeeded($company)) {
                ($this->report)('Demo-Daten bereits vorhanden – übersprungen.');

                return;
            }

            $this->data->wipe($company);
            $this->data->seed($company);
            ($this->report)('Demo-Daten angelegt.');
        });

        return $company;
    }

    /** Drop and rebuild only the demo workshop's business data. */
    public function reset(): Company
    {
        $company = $this->ensureAccounts();

        $this->withTenant($company, function () use ($company): void {
            $this->data->wipe($company);
            $this->data->seed($company);
        });

        ($this->report)('Demo-Werkstatt zurückgesetzt.');

        return $company;
    }

    public function ensureAccounts(): Company
    {
        Artisan::call('plans:sync');

        $company = self::find() ?? $this->provisionCompany();

        $this->configureCompany($company);
        $this->roleProvisioner->seedRolesForCompany($company);

        /** @var array<string, array{email: string, name: string, password: string|null, password_env: string}> $accounts */
        $accounts = config('kfz_demo.accounts', []);

        foreach ($accounts as $role => $account) {
            $user = $this->ensureUser($company, $account['email'], $account['name'], $account['password'], $account['password_env']);
            $this->assignRole($user, $role);
        }

        /** @var array{email: string, name: string, role: string, password: string|null, password_env: string} $readonly */
        $readonly = config('kfz_demo.readonly');
        $demoUser = $this->ensureUser($company, $readonly['email'], $readonly['name'], $readonly['password'], $readonly['password_env']);
        $demoUser->forceFill(['is_demo' => true])->save();
        $this->assignRole($demoUser, $readonly['role']);

        $this->withTenant($company, fn () => $this->ensureEmployeeProfiles($company));

        return $company->refresh();
    }

    private function provisionCompany(): Company
    {
        /** @var array{email: string, name: string, password: string|null, password_env: string} $owner */
        $owner = config('kfz_demo.accounts.owner');

        $password = $this->initialPassword($owner['email'], $owner['password'], $owner['password_env']);

        $company = CurrentTenant::withoutRls(fn (): Company => $this->provisionTenant->execute(
            companyName: (string) config('kfz_demo.company.name'),
            ownerName: $owner['name'],
            email: $owner['email'],
            password: $password,
        )['company']);

        $company->forceFill(['slug' => self::SLUG])->save();

        return $company;
    }

    private function configureCompany(Company $company): void
    {
        $plan = Plan::query()->where('key', (string) config('kfz_demo.company.plan', 'enterprise'))->first();

        $settings = is_array($company->settings) ? $company->settings : [];
        $onboarding = OnboardingChecklist::initialState();

        foreach (array_keys($onboarding['steps']) as $key) {
            $onboarding['steps'][$key] = [
                'completed' => true,
                'completed_at' => now()->toIso8601String(),
            ];
        }

        $onboarding['completed'] = true;
        $settings['onboarding'] = $onboarding;
        $settings['demo_workshop'] = true;

        $company->forceFill([
            'name' => (string) config('kfz_demo.company.name'),
            'legal_name' => (string) config('kfz_demo.company.legal_name'),
            'email' => (string) config('kfz_demo.company.email'),
            'phone' => (string) config('kfz_demo.company.phone'),
            'address' => config('kfz_demo.company.address'),
            'plan_id' => $plan->id ?? $company->plan_id,
            'billing_status' => BillingStatus::ACTIVE,
            'trial_ends_at' => null,
            'suspended_at' => null,
            'onboarded_at' => $company->onboarded_at ?? now(),
            'settings' => $settings,
        ])->save();

        foreach (FeatureCatalog::keys() as $feature) {
            Feature::for($company)->forget($feature);
        }

        FeatureCache::forget($company);
    }

    private function ensureUser(Company $company, string $email, string $name, ?string $password, string $passwordEnv): User
    {
        return CurrentTenant::withoutRls(function () use ($company, $email, $name, $password, $passwordEnv): User {
            $user = User::withoutCompanyScope()->withTrashed()->where('email', $email)->first();

            if ($user !== null && $user->company_id !== $company->id) {
                throw new RuntimeException("Demo-Konto {$email} gehört bereits zu einem anderen Betrieb.");
            }

            if ($user === null) {
                $user = new User;
                $user->forceFill([
                    'company_id' => $company->id,
                    'name' => $name,
                    'email' => $email,
                    'password' => $this->initialPassword($email, $password, $passwordEnv),
                    'locale' => 'de',
                    'joined_at' => now(),
                ])->save();
            } else {
                if ($user->trashed()) {
                    $user->restore();
                }

                $user->forceFill(['name' => $name, 'disabled_at' => null]);

                if ($password !== null && $password !== '' && ! Hash::check($password, (string) $user->password)) {
                    $user->forceFill(['password' => $password]);
                }

                $user->save();
            }

            app(LoginRateLimiter::class)->clear($email);

            return $user;
        });
    }

    private function initialPassword(string $email, ?string $configured, string $envName): string
    {
        if ($configured !== null && $configured !== '') {
            return $configured;
        }

        $generated = Str::password(20, symbols: false);
        ($this->report)("Passwort für {$email} generiert ({$envName} ist leer): {$generated}");

        return $generated;
    }

    private function assignRole(User $user, string $role): void
    {
        CurrentTenant::withoutRls(function () use ($user, $role): void {
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);
            $user->syncRoles([]);
            $this->roleProvisioner->assignRole($user, $role);
        });
    }

    private function ensureEmployeeProfiles(Company $company): void
    {
        $colors = ['#4c4ee0', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#64748b'];

        /** @var array<string, array{email: string, name: string}> $accounts */
        $accounts = config('kfz_demo.accounts', []);
        $index = 0;

        foreach ($accounts as $role => $account) {
            $user = User::query()->where('email', $account['email'])->first();

            if ($user === null) {
                continue;
            }

            [$first, $last] = array_pad(explode(' ', $account['name'], 2), 2, '');

            EmployeeProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'phone' => sprintf('0171 55%05d', 100 + $index),
                    'employment_start' => now()->subYears(6 - $index)->startOfMonth()->toDateString(),
                    'weekly_hours' => $role === 'office' ? 30 : 40,
                    'hourly_cost_cents' => 2600 + $index * 250,
                    'hourly_bill_cents' => $role === 'mechanic' ? 11900 : 9900,
                    'color' => $colors[$index % count($colors)],
                    'active' => true,
                ],
            );

            $index++;
        }

        foreach ([['Kevin', 'Hagedorn'], ['Lena', 'Rolfes']] as $offset => [$first, $last]) {
            EmployeeProfile::query()->firstOrCreate(
                ['first_name' => $first, 'last_name' => $last],
                [
                    'phone' => sprintf('0171 55%05d', 200 + $offset),
                    'employment_start' => now()->subMonths(14 + $offset * 9)->startOfMonth()->toDateString(),
                    'weekly_hours' => 40,
                    'hourly_cost_cents' => 2200,
                    'hourly_bill_cents' => 11900,
                    'color' => $colors[($index + $offset) % count($colors)],
                    'active' => true,
                ],
            );
        }
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function withTenant(Company $company, callable $callback): mixed
    {
        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            return $callback();
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
