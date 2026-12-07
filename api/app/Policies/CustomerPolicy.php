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

    /**
     * Irreversible GDPR erasure (anonymisation) of a customer: owner only,
     * deliberately not a grantable permission.
     */
    public function eraseGdpr(User $user): bool
    {
        return $user->hasRole('owner');
    }

    public function export(User $user): bool
    {
        return $this->hasPermission($user, 'customers.export');
    }
}
