export type VehicleStatus = "active" | "sold" | "scrapped";

export type HuDueInfo = {
  date: string;
  days_until: number;
  label: string;
  status: "overdue" | "due_today" | "due_soon" | "upcoming" | "ok";
};

export type VehicleTimelineType = "mileage" | "work_order" | "document" | "service_record" | "invoice";

export type VehicleTimelineItem = {
  id: string;
  type: VehicleTimelineType;
  icon: string;
  occurred_at: string;
  title: string;
  summary?: string | null;
  meta: Record<string, unknown>;
};

export type VehicleDocument = {
  id: string;
  vehicle_id: string;
  title: string;
  category: string;
  original_filename: string;
  mime_type: string;
  size_bytes: number;
  uploaded_by?: string | null;
  created_at?: string | null;
};

export type VehicleDocumentDownload = {
  url: string;
  expires_at: string;
  filename: string;
  mime_type: string;
};

export type Vehicle = {
  id: string;
  customer_id: string;
  customer_display_name?: string | null;
  plate: string;
  vin?: string | null;
  hsn?: string | null;
  tsn?: string | null;
  brand?: string | null;
  model?: string | null;
  variant?: string | null;
  first_registration?: string | null;
  fuel_type?: string | null;
  engine_code?: string | null;
  power_kw?: number | null;
  transmission?: string | null;
  color?: string | null;
  next_hu_at?: string | null;
  tire_size_front?: string | null;
  tire_size_rear?: string | null;
  oil_spec?: string | null;
  battery_installed_at?: string | null;
  notes?: string | null;
  status: VehicleStatus;
  latest_mileage_km?: number | null;
  hu_due?: HuDueInfo | null;
  created_at?: string | null;
  updated_at?: string | null;
};

export type VehicleListFilters = {
  q?: string;
  customer_id?: string;
  status?: VehicleStatus;
  page?: number;
  per_page?: number;
};

export type PaginatedVehicles = {
  data: Vehicle[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  links?: Record<string, string | null>;
};

export type VehicleInput = {
  customer_id: string;
  plate: string;
  vin?: string;
  hsn?: string;
  tsn?: string;
  brand?: string;
  model?: string;
  variant?: string;
  first_registration?: string;
  fuel_type?: string;
  engine_code?: string;
  power_kw?: number;
  transmission?: string;
  color?: string;
  next_hu_at?: string;
  tire_size_front?: string;
  tire_size_rear?: string;
  oil_spec?: string;
  battery_installed_at?: string;
  notes?: string;
  status?: VehicleStatus;
};

export type KbaLookupResult = {
  hsn: string;
  tsn: string;
  brand?: string | null;
  model?: string | null;
  variant?: string | null;
  fuel_type?: string | null;
  power_kw?: number | null;
  engine_code?: string | null;
};

export type MileageLog = {
  id: string;
  vehicle_id: string;
  km: number;
  recorded_at: string;
  source: string;
};

export type VehicleMutationResult = {
  data: Vehicle;
  meta?: {
    duplicate_warnings?: Vehicle[];
    warning?: string | null;
    transfer?: {
      id: string;
      from_customer_id: string;
      to_customer_id: string;
    };
  };
};
