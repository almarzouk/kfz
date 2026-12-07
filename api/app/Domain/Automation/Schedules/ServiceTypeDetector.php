<?php

namespace App\Domain\Automation\Schedules;

use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;

final class ServiceTypeDetector
{
    /**
     * @return list<array{
     *     service_type: string,
     *     label: string,
     *     source: string,
     *     matched_item_ids: list<string>
     * }>
     */
    public function detectForWorkOrder(WorkOrder $workOrder, ?Company $company = null): array
    {
        $company ??= Company::query()->find($workOrder->company_id);
        $items = $workOrder->items()->get();
        $tenantMappings = $this->tenantMappings($company);
        $matches = [];

        foreach ($items as $item) {
            if ($item->type === WorkOrderItem::TYPE_TEXT) {
                continue;
            }

            $detected = $this->detectForTitle($item->title, $tenantMappings);

            if ($detected === null) {
                continue;
            }

            $type = $detected['service_type'];

            if (! isset($matches[$type])) {
                $matches[$type] = [
                    'service_type' => $type,
                    'label' => ServiceType::from($type)->label(),
                    'source' => $detected['source'],
                    'matched_item_ids' => [],
                ];
            }

            $matches[$type]['matched_item_ids'][] = $item->id;
        }

        return array_values($matches);
    }

    /**
     * @param  list<array{pattern: string, service_type: string}>  $tenantMappings
     * @return array{service_type: string, source: string}|null
     */
    private function detectForTitle(string $title, array $tenantMappings): ?array
    {
        $normalized = $this->normalize($title);

        foreach ($tenantMappings as $mapping) {
            $pattern = $this->normalize($mapping['pattern']);

            if ($pattern !== '' && str_contains($normalized, $pattern)) {
                return [
                    'service_type' => $mapping['service_type'],
                    'source' => 'tenant_mapping',
                ];
            }
        }

        foreach (DefaultServiceIntervals::titlePatterns() as [$pattern, $type]) {
            if (str_contains($normalized, $this->normalize($pattern))) {
                return [
                    'service_type' => $type->value,
                    'source' => 'default',
                ];
            }
        }

        return null;
    }

    /**
     * @return list<array{pattern: string, service_type: string}>
     */
    private function tenantMappings(?Company $company): array
    {
        if ($company === null) {
            return [];
        }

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

            if (! in_array($serviceType, ServiceType::values(), true)) {
                continue;
            }

            $normalized[] = [
                'pattern' => $pattern,
                'service_type' => $serviceType,
            ];
        }

        return $normalized;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $value);
    }
}
