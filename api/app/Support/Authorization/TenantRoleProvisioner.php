<?php

namespace App\Support\Authorization;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class TenantRoleProvisioner
{
    public function syncPermissions(): void
    {
        Artisan::call('permissions:sync');
    }

    public function seedRolesForCompany(Company $company): void
    {
        $this->syncPermissions();

        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($company->id);

        foreach (DefaultRoleMatrix::permissionsByRole() as $roleName => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => PermissionRegistry::GUARD_WEB,
                'company_id' => $company->id,
            ]);

            $permissionIds = Permission::query()
                ->where('guard_name', PermissionRegistry::GUARD_WEB)
                ->whereIn('name', $permissionNames)
                ->pluck('id');

            $role->syncPermissions($permissionIds);
        }

        $registrar->forgetCachedPermissions();
    }

    public function assignRole(User $user, string $roleName): void
    {
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($user->company_id);

        $user->assignRole($roleName);
    }
}
