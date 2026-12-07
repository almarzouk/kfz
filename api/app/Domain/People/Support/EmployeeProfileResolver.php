<?php

namespace App\Domain\People\Support;

use App\Models\EmployeeProfile;
use App\Models\User;

final class EmployeeProfileResolver
{
    public function forUser(User $user): EmployeeProfile
    {
        $profile = EmployeeProfile::query()
            ->where('user_id', $user->id)
            ->first();

        abort_if($profile === null, 422, 'Kein Mitarbeiterprofil mit diesem Benutzer verknüpft.');

        return $profile;
    }
}
