<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Schedules\ServiceType;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceItemMappingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $company = $this->company($request);

        return response()->json([
            'data' => [
                'service_types' => array_map(
                    static fn (ServiceType $type): array => [
                        'value' => $type->value,
                        'label' => $type->label(),
                    ],
                    ServiceType::cases(),
                ),
                'mappings' => $this->mappings($company),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $validated = $request->validate([
            'mappings' => ['required', 'array', 'max:50'],
            'mappings.*.pattern' => ['required', 'string', 'max:120'],
            'mappings.*.service_type' => ['required', 'string', Rule::in(ServiceType::values())],
        ]);

        $company = $this->company($request);
        $settings = is_array($company->settings) ? $company->settings : [];
        $settings['service_item_mappings'] = $validated['mappings'];
        $company->update(['settings' => $settings]);

        return response()->json([
            'data' => [
                'mappings' => $this->mappings($company->fresh()),
            ],
        ]);
    }

    private function company(Request $request): Company
    {
        $user = $request->user();
        abort_if($user === null, 401);

        return Company::query()->findOrFail($user->company_id);
    }

    /**
     * @return list<array{pattern: string, service_type: string}>
     */
    private function mappings(Company $company): array
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $mappings = $settings['service_item_mappings'] ?? [];

        if (! is_array($mappings)) {
            return [];
        }

        $normalized = [];

        foreach ($mappings as $mapping) {
            if (! is_array($mapping)) {
                continue;
            }

            $pattern = $mapping['pattern'] ?? null;
            $serviceType = $mapping['service_type'] ?? null;

            if (! is_string($pattern) || ! is_string($serviceType)) {
                continue;
            }

            $normalized[] = [
                'pattern' => $pattern,
                'service_type' => $serviceType,
            ];
        }

        return $normalized;
    }
}
