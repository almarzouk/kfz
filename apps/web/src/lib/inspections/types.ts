import type { DamageMarker } from "@werkstattos/ui";

export type InspectionStatus = "draft" | "completed";

export type InspectionReport = {
  id: string;
  status: InspectionStatus;
  status_label?: string | null;
  work_order_id?: string | null;
  work_order_number?: string | null;
  vehicle_id: string;
  vehicle_plate?: string | null;
  customer_id: string;
  customer_display_name?: string | null;
  performed_by: string;
  mileage_km?: number | null;
  fuel_level?: number | null;
  warning_lights: string[];
  damages: DamageMarker[];
  checklist: Record<string, string | number | boolean>;
  valuables_confirmed?: boolean | null;
  loaner?: Record<string, unknown> | null;
  wishes?: string | null;
  signature_document_id?: string | null;
  pdf_document_id?: string | null;
  signed_at?: string | null;
  completed_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
};

export type InspectionReportInput = {
  customer_id: string;
  vehicle_id: string;
  work_order_id?: string | null;
  mileage_km?: number | null;
  fuel_level?: number | null;
  warning_lights?: string[];
  damages?: DamageMarker[];
  checklist?: Record<string, string | number | boolean>;
  valuables_confirmed?: boolean | null;
  loaner?: Record<string, unknown> | null;
  wishes?: string | null;
};

export type InspectionReportPatch = Partial<InspectionReportInput> & {
  signature_data?: string | null;
};

export const WARNING_LIGHT_OPTIONS = [
  { id: "mil", label: "Motorkontrolle" },
  { id: "abs", label: "ABS" },
  { id: "airbag", label: "Airbag" },
  { id: "oil", label: "Öldruck" },
  { id: "battery", label: "Batterie" },
  { id: "tpms", label: "Reifendruck" },
] as const;

export const PHOTO_SLOTS = [
  { id: "front", label: "Vorne" },
  { id: "rear", label: "Hinten" },
  { id: "left", label: "Links" },
  { id: "right", label: "Rechts" },
  { id: "dash", label: "Tacho / km" },
  { id: "interior", label: "Innenraum" },
] as const;

export const CHECKLIST_FIELDS = [
  { id: "tread_fl", label: "Profiltiefe VL (mm)" },
  { id: "tread_fr", label: "Profiltiefe VR (mm)" },
  { id: "tread_rl", label: "Profiltiefe HL (mm)" },
  { id: "tread_rr", label: "Profiltiefe HR (mm)" },
  { id: "pads_visual", label: "Bremsbeläge (sichtbar)" },
  { id: "wipers", label: "Wischer" },
  { id: "lights", label: "Beleuchtung" },
] as const;
