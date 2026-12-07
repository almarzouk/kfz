<?php

namespace App\Support\Authorization;

use App\Support\Tenancy\CurrentTenant;
use Spatie\Permission\Contracts\PermissionsTeamResolver;
use Spatie\Permission\DefaultTeamResolver;

final class CompanyTeamResolver extends DefaultTeamResolver implements PermissionsTeamResolver
{
    public function getPermissionsTeamId(): int|string|null
    {
        if (CurrentTenant::checkSet()) {
            return CurrentTenant::id();
        }

        return parent::getPermissionsTeamId();
    }
}
