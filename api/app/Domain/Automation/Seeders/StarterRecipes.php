<?php

namespace App\Domain\Automation\Seeders;

use App\Domain\Automation\Schedules\ServiceType;

final class StarterRecipes
{
    /**
     * @return list<array{
     *     recipe_key: string,
     *     name: string,
     *     is_active: bool,
     *     trigger: array<string, mixed>,
     *     conditions: list<array<string, mixed>>,
     *     steps: list<array<string, mixed>>,
     *     goal: array<string, mixed>|null,
     *     channel_policy: array<string, mixed>|null,
     *     attribution_days: int,
     *     templates: list<array{key: string, channel: string, subject: string|null, body: string}>
     * }>
     */
    public static function definitions(): array
    {
        return [
            self::oilService(),
            self::wheelBolt(),
            self::huReminder(),
            self::paymentReminder(),
            self::welcome(),
        ];
    }

    /** @return array<string, mixed> */
    private static function oilService(): array
    {
        return [
            'recipe_key' => 'R1_oil_change',
            'name' => 'Ölservice-Erinnerung',
            'is_active' => true,
            'trigger' => [
                'type' => 'schedule.service_due',
                'service_type' => ServiceType::OilChange->value,
                'offsets_days' => [-30, -7, 14],
            ],
            'conditions' => [
                ['field' => 'vehicle.status', 'op' => 'eq', 'value' => 'active'],
                ['field' => 'customer.reachable_via', 'op' => 'any', 'value' => ['email', 'sms']],
            ],
            'steps' => [
                [
                    'offset_days' => -30,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'oil_reminder_30'],
                ],
                [
                    'offset_days' => -7,
                    'action' => 'message.send',
                    'params' => ['channel' => 'sms', 'template' => 'oil_reminder_7'],
                ],
                [
                    'offset_days' => 14,
                    'action' => 'task.create',
                    'params' => ['title' => 'Anrufen: Ölservice überfällig'],
                ],
            ],
            'goal' => [
                'type' => 'appointment.booked',
                'service_types' => [ServiceType::OilChange->value, ServiceType::Inspection->value],
                'window' => 'occurrence',
                'cancels_pending' => true,
            ],
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
                'max_msgs_per_customer_per_week' => 2,
            ],
            'attribution_days' => 30,
            'templates' => [
                [
                    'key' => 'oil_reminder_30',
                    'channel' => 'email',
                    'subject' => 'Ölservice fällig für {{vehicle.plate}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

für Ihr Fahrzeug {{vehicle.model}} ({{vehicle.plate}}) steht der Ölservice am {{due_date}} an.

Vereinbaren Sie bequem online einen Termin:
{{booking_link}}

Öffnungszeiten: {{workshop.hours}}

Mit freundlichen Grüßen
{{workshop.name}}
TEXT,
                ],
                [
                    'key' => 'oil_reminder_7',
                    'channel' => 'sms',
                    'subject' => null,
                    'body' => '{{workshop.name}}: Ölservice für {{vehicle.plate}} in 7 Tagen. Termin: {{booking_link}}',
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function wheelBolt(): array
    {
        return [
            'recipe_key' => 'R2_wheel_bolt',
            'name' => 'Radschrauben-Nachkontrolle',
            'is_active' => true,
            'trigger' => [
                'type' => 'service.recorded',
                'service_type' => ServiceType::TireChange->value,
            ],
            'conditions' => [],
            'steps' => [
                [
                    'offset_days' => 3,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'wheel_bolt_reminder'],
                ],
            ],
            'goal' => null,
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
            ],
            'attribution_days' => 30,
            'templates' => [
                [
                    'key' => 'wheel_bolt_reminder',
                    'channel' => 'email',
                    'subject' => 'Radschrauben nachziehen — {{vehicle.plate}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

nach dem Reifenwechsel an Ihrem {{vehicle.model}} ({{vehicle.plate}}) empfehlen wir eine Nachkontrolle der Radschrauben nach 50–100 km.

Bitte kommen Sie dafür kurz vorbei — dauert ca. 5 Minuten, ohne Termin.

Öffnungszeiten: {{workshop.hours}}

Oder buchen Sie online einen Termin:
{{booking_link}}

Mit freundlichen Grüßen
{{workshop.name}}
TEXT,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function huReminder(): array
    {
        return [
            'recipe_key' => 'R3_hu_reminder',
            'name' => 'HU/TÜV-Erinnerung',
            'is_active' => true,
            'trigger' => [
                'type' => 'schedule.hu_due',
                'offsets_days' => [-90, -30, -7, 7],
            ],
            'conditions' => [
                ['field' => 'vehicle.status', 'op' => 'eq', 'value' => 'active'],
            ],
            'steps' => [
                [
                    'offset_days' => -90,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'hu_reminder_90'],
                ],
                [
                    'offset_days' => -30,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'hu_reminder_30'],
                ],
                [
                    'offset_days' => -7,
                    'action' => 'message.send',
                    'params' => ['channel' => 'sms', 'template' => 'hu_reminder_7'],
                ],
                [
                    'offset_days' => 7,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'hu_overdue'],
                ],
            ],
            'goal' => [
                'type' => 'appointment.booked',
                'service_types' => [ServiceType::Inspection->value],
                'window' => 'occurrence',
                'cancels_pending' => true,
            ],
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
                'max_msgs_per_customer_per_week' => 2,
            ],
            'attribution_days' => 30,
            'templates' => [
                [
                    'key' => 'hu_reminder_90',
                    'channel' => 'email',
                    'subject' => 'HU fällig am {{due_date}} — {{vehicle.plate}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

die Hauptuntersuchung (HU) für {{vehicle.model}} ({{vehicle.plate}}) ist am {{due_date}} fällig.

Planen Sie rechtzeitig einen Termin:
{{booking_link}}

Mit freundlichen Grüßen
{{workshop.name}}
TEXT,
                ],
                [
                    'key' => 'hu_reminder_30',
                    'channel' => 'email',
                    'subject' => 'HU in 30 Tagen — {{vehicle.plate}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

die HU für {{vehicle.plate}} steht am {{due_date}} an. Bitte vereinbaren Sie einen Termin:
{{booking_link}}

{{workshop.name}} · {{workshop.phone}}
TEXT,
                ],
                [
                    'key' => 'hu_reminder_7',
                    'channel' => 'sms',
                    'subject' => null,
                    'body' => '{{workshop.name}}: HU für {{vehicle.plate}} in 7 Tagen ({{due_date}}). Termin: {{booking_link}}',
                ],
                [
                    'key' => 'hu_overdue',
                    'channel' => 'email',
                    'subject' => 'HU überfällig — {{vehicle.plate}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

die HU für {{vehicle.plate}} ist seit dem {{due_date}} überfällig. Fahren ohne gültige HU kann Bußgeld nach sich ziehen.

Bitte vereinbaren Sie umgehend einen Termin:
{{booking_link}}

Mit freundlichen Grüßen
{{workshop.name}}
TEXT,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function paymentReminder(): array
    {
        return [
            'recipe_key' => 'R11_payment_reminder',
            'name' => 'Zahlungserinnerung',
            'is_active' => true,
            'trigger' => [
                'type' => 'invoice.overdue',
            ],
            'conditions' => [],
            'steps' => [
                [
                    'offset_days' => 3,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'payment_reminder_friendly'],
                ],
                [
                    'offset_days' => 14,
                    'action' => 'task.create',
                    'params' => ['title' => 'Mahnung vorbereiten'],
                ],
            ],
            'goal' => null,
            'channel_policy' => [
                'quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00'],
            ],
            'attribution_days' => 30,
            'templates' => [
                [
                    'key' => 'payment_reminder_friendly',
                    'channel' => 'email',
                    'subject' => 'Freundliche Zahlungserinnerung — Rechnung {{invoice.number}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

zu Rechnung {{invoice.number}} über {{invoice.total}} ist die Zahlung bis {{invoice.due_date}} fällig.

Falls die Überweisung bereits erfolgt ist, betrachten Sie diese Nachricht bitte als gegenstandslos.

Bei Rückfragen erreichen Sie uns unter {{workshop.phone}}.

Mit freundlichen Grüßen
{{workshop.name}}
TEXT,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function welcome(): array
    {
        return [
            'recipe_key' => 'R15_welcome',
            'name' => 'Willkommen',
            'is_active' => true,
            'trigger' => [
                'type' => 'invoice.first_finalized',
            ],
            'conditions' => [],
            'steps' => [
                [
                    'offset_days' => 0,
                    'action' => 'message.send',
                    'params' => ['channel' => 'email', 'template' => 'welcome_customer'],
                ],
            ],
            'goal' => null,
            'channel_policy' => [
                'quiet_hours' => ['enabled' => false],
            ],
            'attribution_days' => 30,
            'templates' => [
                [
                    'key' => 'welcome_customer',
                    'channel' => 'email',
                    'subject' => 'Willkommen bei {{workshop.name}}',
                    'body' => <<<'TEXT'
Guten Tag {{customer.name}},

herzlich willkommen bei {{workshop.name}}! Wir freuen uns, Sie als Kunden begrüßen zu dürfen.

Ab sofort können Sie Termine online buchen:
{{booking_link}}

Öffnungszeiten: {{workshop.hours}}
Telefon: {{workshop.phone}}

Mit freundlichen Grüßen
Ihr Team von {{workshop.name}}
TEXT,
                ],
            ],
        ];
    }
}
