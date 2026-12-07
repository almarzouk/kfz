<?php

namespace App\Domain\Portal\Support;

use App\Models\Company;
use App\Support\Platform\OnboardingChecklist;

final class PortalBrandingResolver
{
    /** @return array{name: string, logo_url: string|null, primary_color: string, secondary_color: string}> */
    public function forCompany(Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $onboardingDetail = OnboardingChecklist::detailForCompany($company);
        /** @var array<string, mixed> $data */
        $data = $onboardingDetail['data'] ?? [];
        /** @var array<string, mixed> $logo */
        $logo = is_array($data['logo'] ?? null) ? $data['logo'] : [];
        /** @var array<string, mixed> $branding */
        $branding = is_array($settings['portal_branding'] ?? null) ? $settings['portal_branding'] : [];

        return [
            'name' => $company->name,
            'logo_url' => is_string($logo['url'] ?? null) ? $logo['url'] : null,
            'primary_color' => is_string($branding['primary_color'] ?? null)
                ? $branding['primary_color']
                : '#2563eb',
            'secondary_color' => is_string($branding['secondary_color'] ?? null)
                ? $branding['secondary_color']
                : '#64748b',
        ];
    }
}
