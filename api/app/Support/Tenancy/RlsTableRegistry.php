<?php

namespace App\Support\Tenancy;

final class RlsTableRegistry
{
    /** @return list<string> */
    public static function tenantTables(): array
    {
        return [
            'users',
            'user_invitations',
            'tenant_probes',
            'tenant_counters',
            'usage_metrics',
            'customers',
            'vehicles',
            'work_orders',
            'work_order_status_events',
            'work_order_assignees',
            'work_order_items',
            'work_order_tasks',
            'work_order_media',
            'work_order_comments',
            'customer_consents',
            'communications',
            'customer_imports',
            'mileage_logs',
            'vehicle_ownership_transfers',
            'vehicle_documents',
            'resources',
            'appointments',
            'bookable_services',
            'suppliers',
            'stock_locations',
            'parts',
            'stock_movements',
            'stock_levels',
            'tire_storages',
            'subscription_products',
            'customer_subscriptions',
            'subscription_redemptions',
            'subscription_period_invoices',
            'inspection_reports',
            'employee_profiles',
            'employee_qualifications',
            'availabilities',
            'time_entries',
            'kiosk_stations',
            'kiosk_sync_events',
            'billing_documents',
            'billing_document_items',
            'document_counters',
            'payments',
            'billing_document_files',
            'service_records',
            'service_schedules',
            'automation_rules',
            'automation_occurrences',
            'automation_executions',
            'revenue_attributions',
        ];
    }

    public static function hasRls(string $table): bool
    {
        return in_array($table, self::tenantTables(), true);
    }
}
