<?php

namespace App\Policies;

use App\Models\User;

class CustomerPolicy extends TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'customers.view');
    }

    public function view(User $user): bool
    {
        return $this->hasPermission($user, 'customers.view');
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'customers.create');
    }

    public function update(User $user): bool
    {
        return $this->hasPermission($user, 'customers.update');
    }

    public function delete(User $user): bool
    {
        return $this->hasPermission($user, 'customers.delete');
    }

    public function export(User $user): bool
    {
        return $this->hasPermission($user, 'customers.export');
    }
}
