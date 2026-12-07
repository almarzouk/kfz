<?php

namespace App\Domain\Platform\Features;

final class FeatureCatalog
{
    public const KILL_SWITCH_PREFIX = 'kill_switch:';

    /**
     * @return array<string, array{label: string, description: string, default: bool}>
     */
    public static function definitions(): array
    {
        return [
            'customer_portal' => self::entry('Kundenportal', 'Vollständiges Kundenportal mit Self-Service.'),
            'automation_engine' => self::entry('Automation (Recipes)', 'Vordefinierte Automatisierungs-Rezepte.', default: true),
            'automation_builder' => self::entry('Automation Builder', 'Visueller Regel-Editor für Automationen.'),
            'sms_channel' => self::entry('SMS-Kanal', 'SMS-Versand in Automationen und Kommunikation.'),
            'whatsapp_channel' => self::entry('WhatsApp-Kanal', 'WhatsApp-Versand in Automationen.'),
            'inventory_module' => self::entry('Lagermodul', 'Lagerverwaltung und Bestandsführung.', default: true),
            'tire_hotel' => self::entry('Reifenhotel', 'Reifeneinlagerung verwalten.'),
            'subscriptions_module' => self::entry('Werkstatt-Abos', 'Wiederkehrende Kundenleistungen.'),
            'ai_assistant' => self::entry('KI-Assistent', 'KI-gestützte Funktionen im Tagesgeschäft.'),
            'advanced_reports' => self::entry('Erweiterte Berichte', 'Operative und strategische Auswertungen.'),
            'multi_location' => self::entry('Mehrere Standorte', 'Verwaltung mehrerer Werkstatt-Standorte.'),
            'api_access' => self::entry('API-Zugang', 'REST-API für Integrationen.'),
            'online_booking_public' => self::entry('Online-Terminbuchung', 'Öffentliche Terminbuchung für Kunden.'),
            'plantafel' => self::entry('Plantafel', 'Kapazitäts- und Ressourcenplanung.'),
            'e_invoice_xml' => self::entry('E-Rechnung (XML)', 'ZUGFeRD/XRechnung XML-Export.', default: true),
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    public static function defaultFor(string $feature): bool
    {
        return self::definitions()[$feature]['default'] ?? false;
    }

    public static function killSwitchName(string $feature): string
    {
        return self::KILL_SWITCH_PREFIX.$feature;
    }

    /** @return array{label: string, description: string, default: bool} */
    private static function entry(string $label, string $description, bool $default = false): array
    {
        return [
            'label' => $label,
            'description' => $description,
            'default' => $default,
        ];
    }
}
