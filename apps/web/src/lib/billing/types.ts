export type BillingDocumentType =
  | "quote"
  | "order_confirmation"
  | "invoice"
  | "credit_note"
  | "subscription_invoice"
  | "payment_reminder"
  | "dunning_notice";

export type BillingDocumentStatus =
  | "draft"
  | "finalized"
  | "sent"
  | "approved"
  | "declined"
  | "expired"
  | "paid"
  | "partially_paid"
  | "overdue"
  | "cancelled";

export type BillingDocumentItem = {
  id: string;
  position: number;
  type: string;
  title: string;
  description?: string | null;
  qty: string;
  unit: string;
  unit_price_cents: number;
  vat_rate: string;
  discount_percent: string;
  source_item_id?: string | null;
};

export type BillingTotals = {
  net_cents: number;
  vat_cents: number;
  gross_cents: number;
  net_by_rate?: Record<string, number>;
  vat_by_rate?: Record<string, number>;
  vat_breakdown?: Array<{ rate: number; net_cents: number; vat_cents: number }>;
  kleinunternehmer?: boolean;
  kleinunternehmer_hint?: string | null;
};

export type BillingDocument = {
  id: string;
  type: BillingDocumentType;
  number?: string | null;
  status: BillingDocumentStatus;
  customer_id: string;
  vehicle_id?: string | null;
  work_order_id?: string | null;
  related_document_id?: string | null;
  customer_snapshot?: Record<string, unknown> | null;
  vehicle_snapshot?: Record<string, unknown> | null;
  issue_date?: string | null;
  service_date?: string | null;
  due_date?: string | null;
  valid_until?: string | null;
  totals?: BillingTotals | null;
  payment_terms?: string | null;
  footer_text?: string | null;
  integrity_hash?: string | null;
  finalized_at?: string | null;
  sent_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  customer?: { id: string; display_name?: string | null } | null;
  vehicle?: { id: string; plate?: string | null } | null;
  work_order?: { id: string; number?: string | null } | null;
  items?: BillingDocumentItem[];
};

export type PaginatedBillingDocuments = {
  data: BillingDocument[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  links: {
    first?: string | null;
    last?: string | null;
    prev?: string | null;
    next?: string | null;
  };
};

export type BillingDocumentListFilters = {
  type?: BillingDocumentType;
  status?: BillingDocumentStatus;
  page?: number;
  per_page?: number;
};

export type BillingDocumentUpdateInput = {
  issue_date?: string | null;
  service_date?: string | null;
  due_date?: string | null;
  valid_until?: string | null;
  payment_terms?: string | null;
  footer_text?: string | null;
};

export const billingStatusLabels: Record<BillingDocumentStatus, string> = {
  draft: "Entwurf",
  finalized: "Finalisiert",
  sent: "Versendet",
  approved: "Freigegeben",
  declined: "Abgelehnt",
  expired: "Abgelaufen",
  paid: "Bezahlt",
  partially_paid: "Teilweise bezahlt",
  overdue: "Überfällig",
  cancelled: "Storniert",
};

export const billingTypeLabels: Record<BillingDocumentType, string> = {
  quote: "Angebot",
  order_confirmation: "Auftragsbestätigung",
  invoice: "Rechnung",
  credit_note: "Gutschrift",
  subscription_invoice: "Abo-Rechnung",
  payment_reminder: "Zahlungserinnerung",
  dunning_notice: "Mahnung",
};
