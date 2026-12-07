<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates (or updates) the platform admin from KFZ_PLATFORM_ADMIN_EMAIL /
 * KFZ_PLATFORM_ADMIN_PASSWORD and the read-only demo admin
 * demo-admin@kfz.example (KFZ_DEMO_ADMIN_PASSWORD). Idempotent.
 *
 * Empty password variable: a password is generated and printed once, on
 * creation only; later runs leave the existing password untouched. A set
 * variable always (re)sets the password.
 */
class CreatePlatformAdmins extends Command
{
    protected $signature = 'platform:create-admins {--without-demo : Do not create the read-only demo admin}';

    protected $description = 'Create or update the platform admin and the read-only demo admin (apps/admin)';

    public function handle(): int
    {
        $admin = config('platform_admin.admin');
        $email = is_array($admin) ? trim((string) ($admin['email'] ?? '')) : '';

        if ($email === '') {
            $this->warn('KFZ_PLATFORM_ADMIN_EMAIL is empty: no platform admin created.');
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("KFZ_PLATFORM_ADMIN_EMAIL is not a valid e-mail address: {$email}");

            return self::FAILURE;
        } else {
            /** @var array{name?: string, password?: string|null, password_env: string} $admin */
            $this->upsert($email, (string) ($admin['name'] ?? 'Plattform-Admin'), $admin['password'] ?? null, $admin['password_env'], false);
        }

        if (! $this->option('without-demo')) {
            /** @var array{email: string, name: string, password?: string|null, password_env: string} $demo */
            $demo = config('platform_admin.demo');
            $this->upsert($demo['email'], $demo['name'], $demo['password'] ?? null, $demo['password_env'], true);
        }

        return self::SUCCESS;
    }

    private function upsert(string $email, string $name, ?string $password, string $passwordEnv, bool $isDemo): void
    {
        $email = mb_strtolower($email);
        $password = is_string($password) && $password !== '' ? $password : null;

        /** @var PlatformAdmin|null $existing */
        $existing = PlatformAdmin::query()->where('email', $email)->first();

        if ($existing !== null) {
            $existing->forceFill(['name' => $name, 'is_demo' => $isDemo]);

            if ($password !== null) {
                $existing->forceFill(['password' => $password]);
            }

            $existing->save();
            $this->info(sprintf('Updated %s%s%s.', $email, $isDemo ? ' (read-only demo)' : '', $password !== null ? ', password set from '.$passwordEnv : ''));

            return;
        }

        $generated = $password === null;
        $password ??= Str::password(20);

        PlatformAdmin::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_demo' => $isDemo,
        ]);

        $this->info(sprintf('Created %s%s.', $email, $isDemo ? ' (read-only demo)' : ''));

        if ($generated) {
            $this->warn("{$passwordEnv} is empty. Generated password for {$email} (shown once): {$password}");
        }
    }
}
