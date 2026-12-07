export type AvailabilityKind = "weekly_pattern" | "vacation" | "sick" | "other_absence";

export type ExpiryStatus = "expired" | "critical" | "warning" | "ok" | null;

export type EmployeeQualification = {
  id: string;
  employee_id: string;
  type: string;
  label: string;
  issued_at?: string | null;
  expires_at?: string | null;
  days_until_expiry?: number | null;
  expiry_status?: ExpiryStatus;
  document_media_id?: string | null;
};

export type EmployeeAddress = {
  street?: string;
  postal_code?: string;
  city?: string;
};

export type EmployeeAccountInput = {
  email: string;
  password: string;
  role?: "manager" | "service_advisor" | "mechanic" | "office";
};

export type EmployeeProfile = {
  id: string;
  user_id?: string | null;
  user_name?: string | null;
  user_email?: string | null;
  first_name: string;
  last_name: string;
  display_name: string;
  phone?: string | null;
  address?: EmployeeAddress | null;
  employment_start?: string | null;
  weekly_hours?: number | null;
  hourly_cost_cents?: number | null;
  hourly_bill_cents?: number | null;
  has_pin: boolean;
  has_badge: boolean;
  color?: string | null;
  active: boolean;
  qualifications?: EmployeeQualification[];
  availabilities?: Availability[];
};

export type Availability = {
  id: string;
  employee_id: string;
  employee_name?: string | null;
  employee_color?: string | null;
  kind: AvailabilityKind;
  kind_label?: string | null;
  pattern?: Record<string, unknown> | null;
  starts_on: string;
  ends_on: string;
  approved_by?: string | null;
  is_approved: boolean;
  note?: string | null;
};

export type EmployeeInput = {
  user_id?: string | null;
  first_name: string;
  last_name: string;
  phone?: string | null;
  address?: EmployeeAddress | null;
  employment_start?: string | null;
  weekly_hours?: number | null;
  hourly_cost_cents?: number | null;
  hourly_bill_cents?: number | null;
  color?: string | null;
  active?: boolean;
  pin?: string | null;
  account?: EmployeeAccountInput | null;
};

export const EMPLOYEE_ROLE_OPTIONS = [
  { value: "mechanic" as const, label: "Mechaniker" },
  { value: "service_advisor" as const, label: "Serviceberater" },
  { value: "office" as const, label: "Büro" },
  { value: "manager" as const, label: "Werkstattleiter" },
];

export type QualificationInput = {
  type: string;
  label: string;
  issued_at?: string | null;
  expires_at?: string | null;
};

export type AvailabilityInput = {
  employee_id: string;
  kind: AvailabilityKind;
  starts_on: string;
  ends_on: string;
  note?: string | null;
};

export type AvailabilityFilters = {
  from: string;
  to: string;
  employee_id?: string;
  absences_only?: boolean;
};

export const QUALIFICATION_PRESETS = [
  { type: "kfz_meister", label: "Kfz-Meister" },
  { type: "au_berechtigung", label: "AU-Berechtigung" },
  { type: "klimaschein", label: "Klimaschein" },
  { type: "hochvolt_1", label: "Hochvolt Stufe 1" },
  { type: "schweiss", label: "Schweißschein" },
] as const;

export const ABSENCE_KIND_OPTIONS = [
  { value: "vacation" as const, label: "Urlaub" },
  { value: "sick" as const, label: "Krank" },
  { value: "other_absence" as const, label: "Sonstige Abwesenheit" },
];

export const expiryBadgeVariant: Record<NonNullable<ExpiryStatus>, string> = {
  expired: "destructive",
  critical: "warning",
  warning: "warning",
  ok: "secondary",
};
