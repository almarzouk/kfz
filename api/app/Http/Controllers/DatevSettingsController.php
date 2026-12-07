<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Support\Platform\DefaultCompanySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DatevSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $company = $this->company($request);

        return response()->json([
            'data' => $this->settings($company),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $validated = $request->validate([
            'berater_nr' => ['nullable', 'string', 'max:20'],
            'mandant_nr' => ['nullable', 'string', 'max:20'],
            'accounts' => ['required', 'array'],
            'accounts.revenue_19' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'accounts.revenue_7' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'accounts.revenue_0' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'accounts.debitor_default' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'accounts.bank' => ['required', 'string', 'regex:/^\d{4,8}$/'],
            'accounts.cash' => ['required', 'string', 'regex:/^\d{4,8}$/'],
        ]);

        $company = $this->company($request);
        $settings = is_array($company->settings) ? $company->settings : [];
        $datev = is_array($settings['datev'] ?? null) ? $settings['datev'] : [];
        $lockedPeriods = is_array($datev['locked_periods'] ?? null) ? $datev['locked_periods'] : [];

        $settings['datev'] = [
            'berater_nr' => $validated['berater_nr'] ?? '',
            'mandant_nr' => $validated['mandant_nr'] ?? '',
            'accounts' => $validated['accounts'],
            'locked_periods' => $lockedPeriods,
        ];
        $company->update(['settings' => $settings]);
        $fresh = $company->fresh();
        abort_if($fresh === null, 500);

        return response()->json([
            'data' => $this->settings($fresh),
        ]);
    }

    /** @return array<string, mixed> */
    private function settings(Company $company): array
    {
        $defaults = DefaultCompanySettings::base()['datev'];
        $settings = is_array($company->settings) ? $company->settings : [];
        $datev = is_array($settings['datev'] ?? null) ? $settings['datev'] : [];
        $accounts = is_array($datev['accounts'] ?? null) ? $datev['accounts'] : [];
        $defaultAccounts = is_array($defaults['accounts'] ?? null) ? $defaults['accounts'] : [];

        return [
            'berater_nr' => (string) ($datev['berater_nr'] ?? $defaults['berater_nr'] ?? ''),
            'mandant_nr' => (string) ($datev['mandant_nr'] ?? $defaults['mandant_nr'] ?? ''),
            'accounts' => [
                'revenue_19' => (string) ($accounts['revenue_19'] ?? $defaultAccounts['revenue_19'] ?? '8400'),
                'revenue_7' => (string) ($accounts['revenue_7'] ?? $defaultAccounts['revenue_7'] ?? '8300'),
                'revenue_0' => (string) ($accounts['revenue_0'] ?? $defaultAccounts['revenue_0'] ?? '8100'),
                'debitor_default' => (string) ($accounts['debitor_default'] ?? $defaultAccounts['debitor_default'] ?? '10000'),
                'bank' => (string) ($accounts['bank'] ?? $defaultAccounts['bank'] ?? '1200'),
                'cash' => (string) ($accounts['cash'] ?? $defaultAccounts['cash'] ?? '1000'),
            ],
            'locked_periods' => is_array($datev['locked_periods'] ?? null) ? $datev['locked_periods'] : [],
        ];
    }

    private function company(Request $request): Company
    {
        $user = $request->user();
        abort_if($user === null, 401);

        return Company::query()->findOrFail($user->company_id);
    }
}
