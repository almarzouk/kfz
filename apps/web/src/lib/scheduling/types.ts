import type { BadgeVariant } from "@werkstattos/ui";

export type AppointmentStatus =
  | "angefragt"
  | "geplant"
  | "bestaetigt"
  | "erschienen"
  | "no_show"
  | "storniert";

export type WorkshopResource = {
  id: string;
  name: string;
  kind: string;
  capacity: number;
  active: boolean;
  sort: number;
};

export type Appointment = {
  id: string;
  customer_id?: string | null;
  vehicle_id?: string | null;
  work_order_id?: string | null;
  title?: string | null;
  service_type?: string | null;
  starts_at: string;
  ends_at: string;
  resource_id?: string | null;
  assigned_user_id?: string | null;
  status: AppointmentStatus;
  status_label?: string | null;
  source: string;
  notes?: string | null;
  customer_display_name?: string | null;
  vehicle_plate?: string | null;
  vehicle_label?: string | null;
  work_order_number?: string | null;
  resource_name?: string | null;
};

export type AppointmentInput = {
  customer_id?: string | null;
  vehicle_id?: string | null;
  work_order_id?: string | null;
  title?: string | null;
  service_type?: string | null;
  starts_at: string;
  ends_at: string;
  resource_id: string;
  assigned_user_id?: string | null;
  status?: AppointmentStatus;
  notes?: string | null;
};

export type WorkshopResourceInput = {
  name: string;
  kind?: string;
  capacity?: number;
  active?: boolean;
  sort?: number;
};

export type CalendarFilters = {
  from: string;
  to: string;
  resource_id?: string;
};

export const appointmentStatusBadgeVariant: Record<AppointmentStatus, BadgeVariant> = {
  angefragt: "status-anfrage",
  geplant: "status-termin",
  bestaetigt: "status-angenommen",
  erschienen: "status-fertig",
  no_show: "destructive",
  storniert: "status-storniert",
};

export const HOUR_START = 7;
export const HOUR_END = 19;
export const SLOT_MINUTES = 30;
