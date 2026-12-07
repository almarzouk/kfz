<?php

namespace App\Domain\Platform\Features;

final class PlanFeatureMatrix
{
    /** @return array<string, array<string, bool>> */
    public static function byPlanKey(): array
    {
        return [
            'starter' => [
                'customer_portal' => false,
                'automation_engine' => true,
                'automation_builder' => false,
                'sms_channel' => false,
                'whatsapp_channel' => false,
                'inventory_module' => true,
                'tire_hotel' => false,
                'subscriptions_module' => false,
                'ai_assistant' => false,
                'advanced_reports' => false,
                'multi_location' => false,
                'api_access' => false,
                'online_booking_public' => false,
                'plantafel' => false,
                'e_invoice_xml' => true,
            ],
            'professional' => [
                'customer_portal' => true,
                'automation_engine' => true,
                'automation_builder' => true,
                'sms_channel' => true,
                'whatsapp_channel' => true,
                'inventory_module' => true,
                'tire_hotel' => true,
                'subscriptions_module' => true,
                'ai_assistant' => true,
                'advanced_reports' => true,
                'multi_location' => false,
                'api_access' => false,
                'online_booking_public' => true,
                'plantafel' => true,
                'e_invoice_xml' => true,
            ],
            'enterprise' => [
                'customer_portal' => true,
                'automation_engine' => true,
                'automation_builder' => true,
                'sms_channel' => true,
                'whatsapp_channel' => true,
                'inventory_module' => true,
                'tire_hotel' => true,
                'subscriptions_module' => true,
                'ai_assistant' => true,
                'advanced_reports' => true,
                'multi_location' => true,
                'api_access' => true,
                'online_booking_public' => true,
                'plantafel' => true,
                'e_invoice_xml' => true,
            ],
        ];
    }

    /** @return array<string, array<string, int|null>> */
    public static function limitsByPlanKey(): array
    {
        return [
            'starter' => [
                'users' => 3,
                'automation_sends' => 150,
                'ai_actions' => 0,
                'locations' => 1,
                'storage_gb' => 10,
            ],
            'professional' => [
                'users' => 10,
                'automation_sends' => 1000,
                'ai_actions' => 300,
                'locations' => 1,
                'storage_gb' => 10,
            ],
            'enterprise' => [
                'users' => 25,
                'automation_sends' => 5000,
                'ai_actions' => 1500,
                'locations' => 3,
                'storage_gb' => 10,
            ],
        ];
    }

    /** @return list<array{key: string, name: string, price_monthly_cents: int, price_yearly_cents: int, sort: int}> */
    public static function planDefinitions(): array
    {
        return [
            [
                'key' => 'starter',
                'name' => 'Starter',
                'price_monthly_cents' => 9900,
                'price_yearly_cents' => 99000,
                'sort' => 1,
            ],
            [
                'key' => 'professional',
                'name' => 'Professional',
                'price_monthly_cents' => 19900,
                'price_yearly_cents' => 199000,
                'sort' => 2,
            ],
            [
                'key' => 'enterprise',
                'name' => 'Enterprise',
                'price_monthly_cents' => 34900,
                'price_yearly_cents' => 349000,
                'sort' => 3,
            ],
        ];
    }
}
