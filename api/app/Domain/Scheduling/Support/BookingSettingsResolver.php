<?php

namespace App\Domain\Scheduling\Support;

use App\Models\Company;
use App\Support\Platform\DefaultCompanySettings;

final class BookingSettingsResolver
{
    /** @return array{public_enabled: bool, auto_confirm: bool, slot_interval_minutes: int} */
    public function forCompany(Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $booking = is_array($settings['booking'] ?? null) ? $settings['booking'] : [];

        return [
            'public_enabled' => (bool) ($booking['public_enabled'] ?? true),
            'auto_confirm' => (bool) ($booking['auto_confirm'] ?? true),
            'slot_interval_minutes' => max(15, (int) ($booking['slot_interval_minutes'] ?? 30)),
        ];
    }

    /** @return array<string, array{0: string, 1: string}|null> */
    public function openingHours(Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $hours = $settings['opening_hours'] ?? null;

        if (! is_array($hours)) {
            return DefaultCompanySettings::defaultOpeningHours();
        }

        return $hours;
    }
}
