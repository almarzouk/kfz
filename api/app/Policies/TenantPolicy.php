<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

abstract class TenantPolicy
{
    use HandlesAuthorization;

    protected function hasPermission(User $user, string $permission): bool
    {
        return $user->hasPermissionTo($permission);
    }
}
