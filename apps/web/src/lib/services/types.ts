export type ServiceTypeOption = {
  value: string;
  label: string;
};

export type DetectedServiceType = {
  service_type: string;
  label: string;
  source: string;
  matched_item_ids: string[];
};

export type WorkOrderCompletionPreview = {
  detected_service_types: DetectedServiceType[];
  nudge_no_services: boolean;
  allowed_service_types: ServiceTypeOption[];
};

export type ServiceDueInfo = {
  date: string;
  days_until: number;
  label: string;
  status: "overdue" | "due_today" | "due_soon" | "upcoming" | "ok";
};

export type ServiceSchedule = {
  id: string;
  vehicle_id: string;
  service_type: string;
  service_type_label: string;
  last_done_at?: string | null;
  last_done_km?: number | null;
  interval_months?: number | null;
  interval_km?: number | null;
  next_due_at?: string | null;
  next_due_km?: number | null;
  forecast_km_per_day?: number | null;
  due?: ServiceDueInfo | null;
  source: string;
};

export type ServiceItemMapping = {
  pattern: string;
  service_type: string;
};

export type ServiceItemMappingSettings = {
  service_types: ServiceTypeOption[];
  mappings: ServiceItemMapping[];
};

export type CompleteWorkOrderInput = {
  service_types: string[];
  performed_at?: string;
  mileage_km?: number;
  note?: string;
};

export type CompleteWorkOrderResult = {
  work_order: import("@/lib/work-orders/types").WorkOrder;
  service_records: Array<{
    id: string;
    service_type: string;
    performed_at: string;
    mileage_km?: number | null;
  }>;
};
