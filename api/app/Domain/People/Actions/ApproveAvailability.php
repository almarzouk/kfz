<?php

namespace App\Domain\People\Actions;

use App\Domain\People\Events\AbsenceApproved;
use App\Models\Availability;
use App\Models\User;

final class ApproveAvailability
{
    public function execute(Availability $availability, User $approver): Availability
    {
        $availability->approved_by = $approver->id;
        $availability->save();

        $fresh = $availability->fresh(['employee']) ?? $availability;

        AbsenceApproved::dispatch($fresh);

        return $availability;
    }
}
