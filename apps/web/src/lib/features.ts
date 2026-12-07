export const featureCatalog: Record<
  string,
  { label: string; description: string; requiredPlan?: string }
> = {
  customer_portal: {
    label: "Kundenportal",
    description: "Vollständiges Self-Service-Portal für Ihre Kunden.",
    requiredPlan: "Professional",
  },
  automation_engine: {
    label: "Automation (Recipes)",
    description: "Vordefinierte Automatisierungs-Rezepte für Ihre Werkstatt.",
  },
  automation_builder: {
    label: "Automation Builder",
    description: "Visueller Regel-Editor für individuelle Automationen.",
    requiredPlan: "Professional",
  },
  sms_channel: {
    label: "SMS-Kanal",
    description: "SMS-Versand in Automationen und Kundenkommunikation.",
    requiredPlan: "Professional",
  },
  whatsapp_channel: {
    label: "WhatsApp-Kanal",
    description: "WhatsApp-Nachrichten direkt aus der Werkstatt.",
    requiredPlan: "Professional",
  },
  inventory_module: {
    label: "Lagermodul",
    description: "Lagerverwaltung und Bestandsführung.",
  },
  tire_hotel: {
    label: "Reifenhotel",
    description: "Reifeneinlagerung digital verwalten.",
    requiredPlan: "Professional",
  },
  subscriptions_module: {
    label: "Werkstatt-Abos",
    description: "Wiederkehrende Kundenleistungen anbieten.",
    requiredPlan: "Professional",
  },
  ai_assistant: {
    label: "KI-Assistent",
    description: "KI-gestützte Funktionen im Tagesgeschäft.",
    requiredPlan: "Professional",
  },
  advanced_reports: {
    label: "Erweiterte Berichte",
    description: "Operative und strategische Auswertungen.",
    requiredPlan: "Professional",
  },
  multi_location: {
    label: "Mehrere Standorte",
    description: "Verwaltung mehrerer Werkstatt-Standorte.",
    requiredPlan: "Enterprise",
  },
  api_access: {
    label: "API-Zugang",
    description: "REST-API für externe Integrationen.",
    requiredPlan: "Enterprise",
  },
  online_booking_public: {
    label: "Online-Terminbuchung",
    description: "Öffentliche Terminbuchung für Kunden.",
    requiredPlan: "Professional",
  },
  plantafel: {
    label: "Plantafel",
    description: "Kapazitäts- und Ressourcenplanung.",
    requiredPlan: "Professional",
  },
  e_invoice_xml: {
    label: "E-Rechnung (XML)",
    description: "ZUGFeRD/XRechnung XML-Export.",
  },
};

export function featureLabel(feature: string): string {
  return featureCatalog[feature]?.label ?? feature;
}
