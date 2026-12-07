export type PaymentMethod =
  | "bar"
  | "ec"
  | "ueberweisung"
  | "paypal"
  | "sepa"
  | "online"
  | "verrechnung";

export type Payment = {
  id: string;
  document_id: string;
  method: PaymentMethod;
  amount_cents: number;
  paid_at: string;
  reference?: string | null;
  document?: {
    id: string;
    number?: string | null;
    customer?: { display_name?: string | null } | null;
  } | null;
};

export type PaginatedPayments = {
  data: Payment[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
};

export type AgingBucket = {
  label: string;
  count: number;
  open_cents: number;
};

export type ReceivableDocument = {
  id: string;
  number?: string | null;
  status: string;
  customer_name?: string | null;
  due_date?: string | null;
  open_cents: number;
  gross_cents: number;
  paid_cents: number;
  dunning_level: number;
  dunning_fee_cents: number;
  aging_bucket: string;
  days_overdue: number;
};

export type ReceivablesAgingReport = {
  buckets: {
    current: AgingBucket;
    days_1_30: AgingBucket;
    days_31_60: AgingBucket;
    days_61_90: AgingBucket;
    days_90_plus: AgingBucket;
  };
  total_open_cents: number;
  documents: ReceivableDocument[];
};

export const paymentMethodLabels: Record<PaymentMethod, string> = {
  bar: "Bar",
  ec: "EC-Karte",
  ueberweisung: "Überweisung",
  paypal: "PayPal",
  sepa: "SEPA",
  online: "Online",
  verrechnung: "Verrechnung",
};
