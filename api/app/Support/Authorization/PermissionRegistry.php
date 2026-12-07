<?php

namespace App\Support\Authorization;

final class PermissionRegistry
{
    public const GUARD_WEB = 'web';

    public const GUARD_PORTAL = 'portal';

    public const GUARD_PLATFORM = 'platform';

    /**
     * @return array<string, array{group: string, label: string, description: string, guard: string}>
     */
    public static function definitions(): array
    {
        return [
            'dashboard.view' => self::entry('dashboard', 'Dashboard anzeigen', 'Zugriff auf das Werkstatt-Dashboard.'),

            'customers.view' => self::entry('customers', 'Kunden anzeigen', 'Kundenliste und Kundendetails einsehen.'),
            'customers.create' => self::entry('customers', 'Kunden anlegen', 'Neue Kunden erfassen.'),
            'customers.update' => self::entry('customers', 'Kunden bearbeiten', 'Kundendaten ändern.'),
            'customers.delete' => self::entry('customers', 'Kunden löschen', 'Kunden archivieren oder löschen.'),
            'customers.export' => self::entry('customers', 'Kunden exportieren', 'Kundendaten exportieren.'),

            'vehicles.view' => self::entry('vehicles', 'Fahrzeuge anzeigen', 'Fahrzeugdaten einsehen.'),
            'vehicles.manage' => self::entry('vehicles', 'Fahrzeuge verwalten', 'Fahrzeuge anlegen und bearbeiten.'),

            'appointments.view' => self::entry('appointments', 'Termine anzeigen', 'Terminübersicht einsehen.'),
            'appointments.manage' => self::entry('appointments', 'Termine verwalten', 'Termine planen und bearbeiten.'),

            'work_orders.view' => self::entry('work_orders', 'Aufträge anzeigen', 'Werkstattaufträge einsehen.'),
            'work_orders.update_status' => self::entry('work_orders', 'Auftragsstatus ändern', 'Status von Werkstattaufträgen aktualisieren.'),
            'work_orders.create' => self::entry('work_orders', 'Aufträge anlegen', 'Neue Werkstattaufträge erstellen.'),
            'work_orders.assign' => self::entry('work_orders', 'Aufträge zuweisen', 'Mechaniker Aufträgen zuweisen.'),
            'work_orders.approve_qc' => self::entry('work_orders', 'Qualitätskontrolle freigeben', 'QC-Freigaben erteilen.'),
            'work_orders.pricing' => self::entry('work_orders', 'Auftragspreise bearbeiten', 'Preise und Positionen in Aufträgen bearbeiten.'),

            'inspections.perform' => self::entry('inspections', 'Dialogannahme durchführen', 'Fahrzeugannahme und Checklisten ausfüllen.'),

            'quotes.manage' => self::entry('quotes', 'Angebote verwalten', 'Angebote erstellen und bearbeiten.'),
            'invoices.manage' => self::entry('invoices', 'Rechnungen verwalten', 'Rechnungen erstellen, finalisieren und stornieren.'),

            'payments.manage' => self::entry('payments', 'Zahlungen verwalten', 'Zahlungseingänge erfassen und zuordnen.'),
            'dunning.manage' => self::entry('dunning', 'Mahnwesen verwalten', 'Mahnungen erstellen und versenden.'),

            'inventory.view' => self::entry('inventory', 'Lager anzeigen', 'Lagerbestände einsehen.'),
            'inventory.consume' => self::entry('inventory', 'Lager entnehmen', 'Teile für Aufträge verbuchen.'),
            'inventory.manage' => self::entry('inventory', 'Lager verwalten', 'Artikel und Bestände pflegen.'),
            'inventory.purchase' => self::entry('inventory', 'Einkauf verwalten', 'Bestellungen und Wareneingänge buchen.'),

            'tire_storage.view' => self::entry('tire_storage', 'Reifeneinlagerung anzeigen', 'Eingelagerte Reifensätze einsehen.'),
            'tire_storage.manage' => self::entry('tire_storage', 'Reifeneinlagerung verwalten', 'Reifeneinlagerung verwalten.'),

            'automation.view' => self::entry('automation', 'Automationen anzeigen', 'Automatisierungsregeln einsehen.'),
            'automation.manage' => self::entry('automation', 'Automationen verwalten', 'Automatisierungsregeln konfigurieren.'),

            'subscriptions_customers.manage' => self::entry('subscriptions', 'Kunden-Abos verwalten', 'Wiederkehrende Kundenleistungen verwalten.'),

            'employees.view' => self::entry('employees', 'Mitarbeiter anzeigen', 'Team und Mitarbeiterdaten einsehen.'),
            'employees.manage' => self::entry('employees', 'Mitarbeiter verwalten', 'Mitarbeiter einladen und verwalten.'),
            'time.admin.view' => self::entry('time', 'Zeiterfassung (Admin) anzeigen', 'Zeiterfassungen des Teams einsehen.'),
            'time.track' => self::entry('time', 'Zeit erfassen', 'Eigene Arbeitszeit erfassen.'),

            'reports.view' => self::entry('reports', 'Berichte (vollständig)', 'Alle Auswertungen und KPIs einsehen.'),
            'reports.view_operational' => self::entry('reports', 'Betriebsberichte', 'Operative Auswertungen einsehen.'),
            'reports.view_receivables' => self::entry('reports', 'Forderungsberichte', 'Debitoren- und Mahnauswertungen einsehen.'),

            'settings.manage' => self::entry('settings', 'Einstellungen verwalten', 'Werkstatt-Einstellungen ändern.'),
            'billing_saas.manage' => self::entry('billing', 'SaaS-Abrechnung verwalten', 'Plan, Abrechnung und Zahlungsmittel verwalten.'),

            'portal.manage' => self::entry('portal', 'Kundenportal verwalten', 'Kunden zum Portal einladen und verwalten.'),

            'ai.use' => self::entry('ai', 'KI-Funktionen nutzen', 'KI-gestützte Funktionen im Tagesgeschäft nutzen.'),
        ];
    }

    /** @return list<string> */
    public static function names(?string $guard = self::GUARD_WEB): array
    {
        return array_keys(array_filter(
            self::definitions(),
            fn (array $definition): bool => $guard === null || $definition['guard'] === $guard,
        ));
    }

    /** @return list<string> */
    public static function groups(): array
    {
        $groups = array_map(
            fn (array $definition): string => $definition['group'],
            self::definitions(),
        );

        return array_values(array_unique($groups));
    }

    /** @return array{group: string, label: string, description: string, guard: string} */
    private static function entry(string $group, string $label, string $description, string $guard = self::GUARD_WEB): array
    {
        return [
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'guard' => $guard,
        ];
    }
}
