<?php

namespace App\Domain\Automation\Seeders;

use App\Domain\Automation\Schedules\ServiceType;

/** Recipes R4–R10, R12–R14, R16 (extends StarterRecipes R1–R3, R11, R15). */
final class ExtendedRecipes
{
    /** @return list<array<string, mixed>> */
    public static function definitions(): array
    {
        return [
            self::inspectionReminder(),
            self::brakeFluidReminder(),
            self::acServiceReminder(),
            self::batteryCheckReminder(),
            self::quoteFollowUp(),
            self::googleReview(),
            self::inactiveCustomer(),
            self::noShowFollowUp(),
            self::intakeUpsell(),
            self::seasonAutumn(),
            self::seasonSpring(),
        ];
    }

    /** @return array<string, mixed> */
    private static function inspectionReminder(): array
    {
        return [
            'recipe_key' => 'R4_inspection',
            'name' => 'Inspektion-Erinnerung',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::Inspection->value, 'offsets_days' => [-21, -7]],
            'conditions' => [['field' => 'vehicle.status', 'op' => 'eq', 'value' => 'active']],
            'steps' => [['offset_days' => -21, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'inspection_reminder_21']]],
            'goal' => ['type' => 'appointment.booked', 'service_types' => [ServiceType::Inspection->value], 'window' => 'occurrence', 'cancels_pending' => true],
            'channel_policy' => ['quiet_hours' => ['enabled' => true, 'start' => '20:00', 'end' => '08:00']],
            'attribution_days' => 30,
            'templates' => [['key' => 'inspection_reminder_21', 'channel' => 'email', 'subject' => 'Inspektion fällig — {{vehicle.plate}}', 'body' => 'Guten Tag {{customer.name}}, Ihre Inspektion für {{vehicle.plate}} steht an. Termin: {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function brakeFluidReminder(): array
    {
        return [
            'recipe_key' => 'R7_brake_fluid',
            'name' => 'Bremsflüssigkeit',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::BrakeFluid->value, 'offsets_days' => [-30]],
            'conditions' => [],
            'steps' => [['offset_days' => -30, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'brake_fluid_reminder']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'brake_fluid_reminder', 'channel' => 'email', 'subject' => 'Bremsflüssigkeit — {{vehicle.plate}}', 'body' => 'Bremsflüssigkeitswechsel empfohlen für {{vehicle.plate}}. {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function acServiceReminder(): array
    {
        return [
            'recipe_key' => 'R8_ac_service',
            'name' => 'Klimaservice',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::AcService->value, 'offsets_days' => [-14]],
            'conditions' => [],
            'steps' => [['offset_days' => -14, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'ac_service_reminder']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'ac_service_reminder', 'channel' => 'email', 'subject' => 'Klimaservice — {{vehicle.plate}}', 'body' => 'Klimaservice für {{vehicle.plate}} empfohlen. {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function batteryCheckReminder(): array
    {
        return [
            'recipe_key' => 'R9_battery',
            'name' => 'Batterie-Check',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::Battery->value, 'offsets_days' => [-7]],
            'conditions' => [],
            'steps' => [['offset_days' => -7, 'action' => 'message.send', 'params' => ['channel' => 'sms', 'template' => 'battery_check']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'battery_check', 'channel' => 'sms', 'subject' => null, 'body' => '{{workshop.name}}: Batteriecheck für {{vehicle.plate}} empfohlen.']],
        ];
    }

    /** @return array<string, mixed> */
    private static function quoteFollowUp(): array
    {
        return [
            'recipe_key' => 'R10_quote_followup',
            'name' => 'KVA-Nachfass',
            'is_active' => true,
            'trigger' => ['type' => 'invoice.overdue'],
            'conditions' => [],
            'steps' => [['offset_days' => 5, 'action' => 'task.create', 'params' => ['title' => 'Angebot nachfassen']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 14,
            'templates' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function googleReview(): array
    {
        return [
            'recipe_key' => 'R12_review_request',
            'name' => 'Google-Bewertung',
            'is_active' => true,
            'trigger' => ['type' => 'invoice.paid'],
            'conditions' => [['field' => 'customer.tags', 'op' => 'contains', 'value' => 'complaint']],
            'steps' => [['offset_days' => 3, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'review_request']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'review_request', 'channel' => 'email', 'subject' => 'Wie war Ihr Besuch?', 'body' => 'Vielen Dank für Ihren Besuch bei {{workshop.name}}. Wir freuen uns über Ihre Bewertung.']],
        ];
    }

    /** @return array<string, mixed> */
    private static function inactiveCustomer(): array
    {
        return [
            'recipe_key' => 'R13_inactive',
            'name' => 'Inaktive Kunden',
            'is_active' => false,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::OilChange->value, 'offsets_days' => [365]],
            'conditions' => [],
            'steps' => [['offset_days' => 365, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'reactivation']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 60,
            'templates' => [['key' => 'reactivation', 'channel' => 'email', 'subject' => 'Wir vermissen Sie', 'body' => 'Lange nicht gesehen! Termin für {{vehicle.plate}}: {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function noShowFollowUp(): array
    {
        return [
            'recipe_key' => 'R14_no_show',
            'name' => 'No-Show Nachverfolgung',
            'is_active' => true,
            'trigger' => ['type' => 'appointment.no_show'],
            'conditions' => [],
            'steps' => [['offset_days' => 0, 'action' => 'message.send', 'params' => ['channel' => 'sms', 'template' => 'no_show_followup']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 14,
            'templates' => [['key' => 'no_show_followup', 'channel' => 'sms', 'subject' => null, 'body' => '{{workshop.name}}: Termin verpasst? Neuer Termin: {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function intakeUpsell(): array
    {
        return [
            'recipe_key' => 'R16_intake_upsell',
            'name' => 'Upsell aus Annahme',
            'is_active' => true,
            'trigger' => ['type' => 'service.recorded', 'service_type' => ServiceType::Inspection->value],
            'conditions' => [],
            'steps' => [['offset_days' => 0, 'action' => 'notification.internal', 'params' => ['title' => 'Upsell prüfen: {{vehicle.plate}}', 'body' => 'Annahme abgeschlossen — Zusatzleistungen anbieten.']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 7,
            'templates' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function seasonAutumn(): array
    {
        return [
            'recipe_key' => 'R5_season_autumn',
            'name' => 'Saison Reifenwechsel Herbst',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::TireChange->value, 'offsets_days' => [-30, -7]],
            'conditions' => [],
            'steps' => [['offset_days' => -30, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'season_autumn']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'season_autumn', 'channel' => 'email', 'subject' => 'Winterreifen — {{vehicle.plate}}', 'body' => 'Zeit für den Reifenwechsel. Termin: {{booking_link}}']],
        ];
    }

    /** @return array<string, mixed> */
    private static function seasonSpring(): array
    {
        return [
            'recipe_key' => 'R6_season_spring',
            'name' => 'Saison Reifenwechsel Frühjahr',
            'is_active' => true,
            'trigger' => ['type' => 'schedule.service_due', 'service_type' => ServiceType::TireChange->value, 'offsets_days' => [-21]],
            'conditions' => [],
            'steps' => [['offset_days' => -21, 'action' => 'message.send', 'params' => ['channel' => 'email', 'template' => 'season_spring']]],
            'goal' => null,
            'channel_policy' => null,
            'attribution_days' => 30,
            'templates' => [['key' => 'season_spring', 'channel' => 'email', 'subject' => 'Sommerreifen — {{vehicle.plate}}', 'body' => 'Sommerreifen montieren? {{booking_link}}']],
        ];
    }
}
