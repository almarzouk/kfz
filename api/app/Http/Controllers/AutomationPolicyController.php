<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Support\AutomationPolicyResolver;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AutomationPolicyController extends Controller
{
    public function show(Request $request, AutomationPolicyResolver $resolver): JsonResponse
    {
        $this->authorize('automation.manage');

        /** @var Company $company */
        $company = $request->user()->company;

        return response()->json(['data' => $resolver->forCompany($company)]);
    }

    public function update(Request $request, AutomationPolicyResolver $resolver): JsonResponse
    {
        $this->authorize('automation.manage');

        $validated = $request->validate([
            'quiet_hours' => ['required', 'array'],
            'quiet_hours.enabled' => ['required', 'boolean'],
            'quiet_hours.start' => ['required', 'string', 'max:5'],
            'quiet_hours.end' => ['required', 'string', 'max:5'],
            'max_msgs_per_customer_per_week' => ['required', 'integer', 'min:1', 'max:20'],
            'fallback_channel' => ['required', 'in:email,sms'],
            'sms_enabled' => ['required', 'boolean'],
        ]);

        /** @var Company $company */
        $company = $request->user()->company;

        DB::transaction(function () use ($company, $validated): void {
            $settings = is_array($company->settings) ? $company->settings : [];
            $settings['automation'] = $validated;
            $settings['quiet_hours'] = $validated['quiet_hours'];
            $company->update(['settings' => $settings]);
        });

        return response()->json(['data' => $resolver->forCompany($company->fresh())]);
    }
}
