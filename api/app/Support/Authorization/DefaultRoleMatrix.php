<?php

namespace App\Support\Authorization;

final class DefaultRoleMatrix
{
    /** @return list<string> */
    public static function roleNames(): array
    {
        return [
            'owner',
            'manager',
            'service_advisor',
            'mechanic',
            'office',
        ];
    }

    /** @return array<string, list<string>> */
    public static function permissionsByRole(): array
    {
        $all = PermissionRegistry::names();

        return [
            'owner' => $all,
            'manager' => [
                'dashboard.view',
                'customers.view',
                'customers.create',
                'customers.update',
                'vehicles.view',
                'vehicles.manage',
                'appointments.view',
                'appointments.manage',
                'work_orders.view',
                'work_orders.update_status',
                'work_orders.create',
                'work_orders.assign',
                'work_orders.approve_qc',
                'work_orders.pricing',
                'inspections.perform',
                'quotes.manage',
                'inventory.view',
                'inventory.consume',
                'inventory.manage',
                'inventory.purchase',
                'tire_storage.view',
                'tire_storage.manage',
                'automation.view',
                'employees.view',
                'time.track',
                'reports.view_operational',
                'portal.manage',
                'ai.use',
            ],
            'service_advisor' => [
                'dashboard.view',
                'customers.view',
                'customers.create',
                'customers.update',
                'vehicles.view',
                'vehicles.manage',
                'appointments.view',
                'appointments.manage',
                'work_orders.view',
                'work_orders.update_status',
                'work_orders.create',
                'work_orders.pricing',
                'inspections.perform',
                'quotes.manage',
                'inventory.view',
                'inventory.consume',
                'tire_storage.view',
                'tire_storage.manage',
                'automation.view',
                'portal.manage',
                'time.track',
                'reports.view_operational',
                'ai.use',
            ],
            'mechanic' => [
                'customers.view',
                'vehicles.view',
                'appointments.view',
                'work_orders.view',
                'work_orders.update_status',
                'inspections.perform',
                'inventory.view',
                'inventory.consume',
                'tire_storage.view',
                'time.track',
                'ai.use',
            ],
            'office' => [
                'dashboard.view',
                'customers.view',
                'customers.create',
                'customers.update',
                'vehicles.view',
                'vehicles.manage',
                'appointments.view',
                'appointments.manage',
                'work_orders.view',
                'work_orders.update_status',
                'work_orders.create',
                'work_orders.pricing',
                'inspections.perform',
                'invoices.manage',
                'payments.manage',
                'dunning.manage',
                'inventory.view',
                'inventory.consume',
                'tire_storage.view',
                'tire_storage.manage',
                'automation.view',
                'subscriptions_customers.manage',
                'time.track',
                'reports.view_receivables',
                'portal.manage',
                'ai.use',
            ],
        ];
    }
}
