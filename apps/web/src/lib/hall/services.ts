const SERVICES: Record<string, string> = {
  oil_change: "Ölwechsel",
  tire_change: "Räderwechsel",
  brake_service: "Bremsen",
  inspection: "Inspektion",
  hu_au: "HU und AU",
  ac_service: "Klimaservice",
  battery: "Batterie",
  service: "Reparatur",
};

export const serviceLabel = (key?: string | null) => (key ? (SERVICES[key] ?? key) : "Ohne Angabe");
