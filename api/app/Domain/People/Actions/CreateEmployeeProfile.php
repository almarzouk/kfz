<?php

namespace App\Domain\People\Actions;

use App\Domain\People\Events\EmployeeCreated;
use App\Domain\People\Support\BadgeTokenGenerator;
use App\Models\EmployeeProfile;
use App\Models\User;
use App\Support\Authorization\TenantRoleProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class CreateEmployeeProfile
{
    public function __construct(
        private readonly BadgeTokenGenerator $badgeTokenGenerator,
        private readonly TenantRoleProvisioner $tenantRoleProvisioner,
    ) {}

    /** @param array<string, mixed> $input */
    public function execute(array $input): EmployeeProfile
    {
        return DB::transaction(function () use ($input): EmployeeProfile {
            $userId = $input['user_id'] ?? null;

            if ($userId === null && isset($input['account']) && is_array($input['account'])) {
                $account = $input['account'];
                $email = $account['email'] ?? null;

                if (is_string($email) && $email !== '') {
                    $user = User::query()->create([
                        'name' => trim("{$input['first_name']} {$input['last_name']}"),
                        'email' => $email,
                        'password' => $account['password'] ?? null,
                        'phone' => $input['phone'] ?? null,
                        'joined_at' => now(),
                    ]);

                    $this->tenantRoleProvisioner->assignRole(
                        $user,
                        is_string($account['role'] ?? null) && $account['role'] !== ''
                            ? $account['role']
                            : 'mechanic',
                    );

                    $userId = $user->id;
                }
            }

            $employee = EmployeeProfile::query()->create([
                'user_id' => $userId,
                'first_name' => $input['first_name'],
                'last_name' => $input['last_name'],
                'phone' => $input['phone'] ?? null,
                'address' => $input['address'] ?? null,
                'employment_start' => $input['employment_start'] ?? null,
                'weekly_hours' => $input['weekly_hours'] ?? null,
                'hourly_cost_cents' => $input['hourly_cost_cents'] ?? null,
                'hourly_bill_cents' => $input['hourly_bill_cents'] ?? null,
                'color' => $input['color'] ?? null,
                'active' => $input['active'] ?? true,
                'badge_token' => $this->badgeTokenGenerator->generate(),
                'kiosk_pin_hash' => isset($input['pin']) && is_string($input['pin'])
                    ? Hash::make($input['pin'])
                    : null,
            ]);

            EmployeeCreated::dispatch($employee);

            return $employee;
        });
    }
}
