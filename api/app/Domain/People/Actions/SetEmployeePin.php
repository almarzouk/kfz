<?php

namespace App\Domain\People\Actions;

use App\Models\EmployeeProfile;
use Illuminate\Support\Facades\Hash;

final class SetEmployeePin
{
    public function execute(EmployeeProfile $employee, string $pin): EmployeeProfile
    {
        $employee->kiosk_pin_hash = Hash::make($pin);
        $employee->save();

        return $employee;
    }
}
