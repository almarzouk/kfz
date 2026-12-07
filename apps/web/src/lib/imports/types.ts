export type ImportField =
  | "external_id"
  | "type"
  | "first_name"
  | "last_name"
  | "company_name"
  | "email"
  | "phone"
  | "mobile"
  | "consent_sms"
  | "vehicle_plate"
  | "vehicle_brand"
  | "vehicle_model"
  | "vehicle_vin";

export type ImportMapping = Partial<Record<ImportField, string | null>>;

export type ImportStats = {
  total_rows: number;
  processed_rows: number;
  created_customers: number;
  updated_customers: number;
  skipped_customers: number;
  created_vehicles: number;
  skipped_vehicles: number;
  error_rows: number;
  duplicate_rows: number;
};

export type ImportRecord = {
  id: string;
  original_filename: string;
  status: string;
  mapping: ImportMapping | null;
  stats: ImportStats | null;
  dedupe_report: Array<Record<string, unknown>>;
  error_rows: Array<Record<string, unknown>>;
  processed_rows: number;
  total_rows: number;
  progress_percent: number;
  started_at?: string | null;
  completed_at?: string | null;
};

export type ImportUploadResult = {
  data: ImportRecord;
  meta: {
    headers: string[];
    sample_rows: Array<Record<string, string | null>>;
    available_fields: ImportField[];
  };
};
