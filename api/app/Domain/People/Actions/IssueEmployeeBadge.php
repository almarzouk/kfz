<?php

namespace App\Domain\People\Actions;

use App\Domain\People\Support\BadgeTokenGenerator;
use App\Models\EmployeeProfile;

final class IssueEmployeeBadge
{
    public function __construct(private readonly BadgeTokenGenerator $badgeTokenGenerator) {}

    public function execute(EmployeeProfile $employee): EmployeeProfile
    {
        if ($employee->badge_token === null) {
            $employee->badge_token = $this->badgeTokenGenerator->generate();
            $employee->save();
        }

        return $employee->fresh() ?? $employee;
    }
}
