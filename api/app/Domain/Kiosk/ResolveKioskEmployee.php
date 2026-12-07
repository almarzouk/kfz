<?php

namespace App\Domain\Kiosk;

use App\Models\EmployeeProfile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class ResolveKioskEmployee
{
    public function byBadge(string $badgeToken): EmployeeProfile
    {
        $employee = EmployeeProfile::query()
            ->where('badge_token', trim($badgeToken))
            ->where('active', true)
            ->first();

        if ($employee === null) {
            throw ValidationException::withMessages([
                'badge' => 'Badge nicht erkannt.',
            ]);
        }

        return $employee;
    }

    public function byPin(string $pin, ?string $employeeId = null): EmployeeProfile
    {
        $query = EmployeeProfile::query()->where('active', true);

        if ($employeeId !== null) {
            $query->where('id', $employeeId);
        }

        $candidates = $query->whereNotNull('kiosk_pin_hash')->get();

        foreach ($candidates as $employee) {
            if (Hash::check($pin, (string) $employee->kiosk_pin_hash)) {
                return $employee;
            }
        }

        throw ValidationException::withMessages([
            'pin' => 'PIN ungültig.',
        ]);
    }
}
