import type { BadgeVariant } from "@werkstattos/ui";

export type WorkOrderStatus =
  | "anfrage"
  | "termin_geplant"
  | "fahrzeug_angenommen"
  | "diagnose"
  | "kva_versendet"
  | "freigabe_erhalten"
  | "in_arbeit"
  | "qualitaetskontrolle"
  | "fertig_zur_abholung"
  | "abgeschlossen"
  | "storniert"
  | "abgelehnt";

export type WorkOrderItemType = "labor" | "part" | "fee" | "text";

export type WorkOrderApprovalStatus =
  | "not_required"
  | "pending"
  | "approved"
  | "declined";

export type WorkOrderTotals = {
  net_cents: number;
  vat_cents: number;
  gross_cents: number;
  vat_breakdown: Array<{ rate: number; net_cents: number; vat_cents: number }>;
};

export type WorkOrderListItem = {
  id: string;
  number: string;
  status: WorkOrderStatus;
  status_label?: string;
  priority: string;
  scheduled_at?: string | null;
  customer_display_name?: string | null;
  vehicle_plate?: string | null;
  vehicle_model?: string | null;
  vehicle_color?: string | null;
  gross_cents?: number | null;
  allowed_next_statuses?: WorkOrderStatus[];
  has_pending_approval?: boolean;
  updated_at?: string | null;
};

export type WorkOrderItem = {
  id: string;
  work_order_id: string;
  position: number;
  type: WorkOrderItemType;
  title: string;
  description?: string | null;
  qty: number;
  unit: string;
  unit_price_cents: number;
  vat_rate: number;
  discount_percent: number;
  labor_minutes_est?: number | null;
  labor_minutes_actual?: number | null;
  approval_status: WorkOrderApprovalStatus;
  approval_locked: boolean;
  approved_at?: string | null;
  line_net_cents: number;
  line_vat_cents: number;
  line_gross_cents: number;
};

export type WorkOrderStatusEvent = {
  id: string;
  from_status?: WorkOrderStatus | null;
  from_status_label?: string | null;
  to_status: WorkOrderStatus;
  to_status_label?: string | null;
  note?: string | null;
  created_at: string;
};

export type WorkOrderMediaKind = "finding" | "before" | "after" | "damage" | "video";

export type WorkOrderMedia = {
  id: string;
  work_order_id: string;
  kind: WorkOrderMediaKind;
  caption?: string | null;
  original_filename: string;
  mime_type: string;
  size_bytes: number;
  share_with_customer: boolean;
  taken_by?: string | null;
  created_at?: string | null;
};

export type WorkOrderTask = {
  id: string;
  work_order_id: string;
  work_order_item_id?: string | null;
  title: string;
  assigned_user_id?: string | null;
  done_at?: string | null;
  done_by?: string | null;
  is_done: boolean;
  source: string;
  due_at?: string | null;
  created_at?: string | null;
};

export type WorkOrderComment = {
  id: string;
  work_order_id: string;
  body: string;
  author_id?: string | null;
  author_name?: string | null;
  created_at?: string | null;
};

export type WorkOrder = {
  id: string;
  number: string;
  customer_id: string;
  vehicle_id: string;
  status: WorkOrderStatus;
  status_label?: string;
  priority: string;
  source: string;
  scheduled_at?: string | null;
  due_at?: string | null;
  completed_at?: string | null;
  customer_wishes?: string | null;
  internal_notes?: string | null;
  totals?: WorkOrderTotals | null;
  allowed_next_statuses?: WorkOrderStatus[];
  customer?: { id: string; display_name?: string | null };
  vehicle?: { id: string; plate?: string; brand?: string; model?: string; color?: string | null };
  status_events?: WorkOrderStatusEvent[];
  items?: WorkOrderItem[];
  tasks?: WorkOrderTask[];
  media?: WorkOrderMedia[];
  comments?: WorkOrderComment[];
  created_at?: string | null;
  updated_at?: string | null;
};

export type WorkOrderListFilters = {
  q?: string;
  status?: WorkOrderStatus;
  customer_id?: string;
  vehicle_id?: string;
  page?: number;
  per_page?: number;
};

export type PaginatedWorkOrders = {
  data: WorkOrderListItem[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
};

export type WorkOrderInput = {
  customer_id: string;
  vehicle_id: string;
  customer_wishes?: string;
  internal_notes?: string;
  priority?: "normal" | "high" | "low";
};

export type StatusTransitionsMeta = {
  board_statuses: Array<{ value: WorkOrderStatus; label: string }>;
  transitions: Record<WorkOrderStatus, WorkOrderStatus[]>;
};

export const statusBadgeVariant: Record<WorkOrderStatus, BadgeVariant> = {
  anfrage: "status-anfrage",
  termin_geplant: "status-termin",
  fahrzeug_angenommen: "status-angenommen",
  diagnose: "status-diagnose",
  kva_versendet: "status-kva",
  freigabe_erhalten: "status-freigabe",
  in_arbeit: "status-in-arbeit",
  qualitaetskontrolle: "status-qs",
  fertig_zur_abholung: "status-fertig",
  abgeschlossen: "status-abgeschlossen",
  storniert: "status-storniert",
  abgelehnt: "destructive",
};
