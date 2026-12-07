<?php

namespace App\Domain\Automation\Support;

use App\Models\Company;
use App\Support\Platform\DefaultCompanySettings;

final class AutomationPolicyResolver
{
    /** @return array<string, mixed> */
    public function forCompany(?Company $company): array
    {
        $defaults = DefaultCompanySettings::base();

        if ($company === null) {
            return [
                'quiet_hours' => $defaults['quiet_hours'],
                'max_msgs_per_customer_per_week' => 2,
                'fallback_channel' => 'email',
                'sms_enabled' => true,
            ];
        }

        $settings = is_array($company->settings) ? $company->settings : [];
        $automation = is_array($settings['automation'] ?? null) ? $settings['automation'] : [];

        return [
            'quiet_hours' => $automation['quiet_hours'] ?? $settings['quiet_hours'] ?? $defaults['quiet_hours'],
            'max_msgs_per_customer_per_week' => (int) ($automation['max_msgs_per_customer_per_week'] ?? 2),
            'fallback_channel' => $automation['fallback_channel'] ?? 'email',
            'sms_enabled' => (bool) ($automation['sms_enabled'] ?? true),
        ];
    }
}
