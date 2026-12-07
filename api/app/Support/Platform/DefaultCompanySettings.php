<?php

namespace App\Support\Platform;

final class DefaultCompanySettings
{
    /** @return array<string, mixed> */
    public static function base(): array
    {
        return [
            'invoice_prefix' => 'RE',
            'quote_prefix' => 'AN',
            'credit_note_prefix' => 'GS',
            'order_confirmation_prefix' => 'AB',
            'payment_reminder_prefix' => 'ZE',
            'dunning_notice_prefix' => 'MA',
            'default_dunning_fee_cents' => 500,
            'work_order_prefix' => 'A',
            'quiet_hours' => [
                'enabled' => true,
                'start' => '20:00',
                'end' => '08:00',
            ],
            'opening_hours' => self::defaultOpeningHours(),
            'booking' => [
                'public_enabled' => true,
                'auto_confirm' => true,
                'slot_interval_minutes' => 30,
            ],
            'inventory' => [
                'allow_negative_stock' => false,
                'markup_matrix' => [
                    ['max_cents' => 1000, 'percent' => 100],
                    ['max_cents' => 10000, 'percent' => 60],
                    ['max_cents' => null, 'percent' => 40],
                ],
            ],
            'roles_seed_version' => 1,
            'default_roles' => [
                'owner',
                'manager',
                'service_advisor',
                'mechanic',
                'office',
            ],
            'recipe_placeholders' => self::recipePlaceholders(),
            'service_item_mappings' => [],
            'datev' => [
                'berater_nr' => '',
                'mandant_nr' => '',
                'accounts' => [
                    'revenue_19' => '8400',
                    'revenue_7' => '8300',
                    'revenue_0' => '8100',
                    'debitor_default' => '10000',
                    'bank' => '1200',
                    'cash' => '1000',
                ],
                'locked_periods' => [],
            ],
            'onboarding' => OnboardingChecklist::initialState(),
        ];
    }

    /** @return array<string, array{0: string, 1: string}|null> */
    public static function defaultOpeningHours(): array
    {
        $weekday = ['09:00', '18:00'];

        return [
            'mon' => $weekday,
            'tue' => $weekday,
            'wed' => $weekday,
            'thu' => $weekday,
            'fri' => $weekday,
            'sat' => ['09:00', '13:00'],
            'sun' => null,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function recipePlaceholders(): array
    {
        return [
            [
                'key' => 'R1_oil_change',
                'name' => 'Ölwechsel-Erinnerung',
                'status' => 'seeded',
            ],
            [
                'key' => 'R2_wheel_bolt',
                'name' => 'Radschrauben-Kontrolle',
                'status' => 'seeded',
            ],
            [
                'key' => 'R3_hu_reminder',
                'name' => 'HU-Erinnerung',
                'status' => 'seeded',
            ],
            [
                'key' => 'R11_payment_reminder',
                'name' => 'Zahlungserinnerung',
                'status' => 'seeded',
            ],
            [
                'key' => 'R15_welcome',
                'name' => 'Willkommen',
                'status' => 'seeded',
            ],
        ];
    }

    /** @return list<string> */
    public static function counterKeys(): array
    {
        return ['invoice', 'quote', 'work_order'];
    }
}
