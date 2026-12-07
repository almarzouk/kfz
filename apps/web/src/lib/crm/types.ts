export type CustomerType = "private" | "business";

export type CustomerAddress = {
  street?: string | null;
  postal_code?: string | null;
  city?: string | null;
};

export type Customer = {
  id: string;
  type: CustomerType;
  display_name: string;
  salutation?: string | null;
  first_name?: string | null;
  last_name?: string | null;
  company_name?: string | null;
  contact_person?: string | null;
  email?: string | null;
  phone?: string | null;
  mobile?: string | null;
  address?: CustomerAddress | null;
  preferred_channel?: string | null;
  tags: string[];
  notes?: string | null;
  source?: string | null;
  portal_invited_at?: string | null;
  archived_at?: string | null;
  deleted_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  vehicles_count?: number;
  work_orders_count?: number;
};

export type CustomerListFilters = {
  q?: string;
  type?: CustomerType;
  archived?: boolean;
  page?: number;
  per_page?: number;
};

export type PaginatedCustomers = {
  data: Customer[];
  meta: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  links?: Record<string, string | null>;
};

export type CustomerInput = {
  type: CustomerType;
  salutation?: string;
  first_name?: string;
  last_name?: string;
  company_name?: string;
  contact_person?: string;
  email?: string;
  phone?: string;
  mobile?: string;
  address?: CustomerAddress;
  preferred_channel?: string;
  tags?: string[];
  notes?: string;
  source?: string;
};

export type CustomerMutationResult = {
  data: Customer;
  meta?: {
    duplicate_warnings?: Customer[];
  };
};

export type ConsentChannel = "email_marketing" | "sms" | "whatsapp" | "phone";

export type ConsentSnapshot = {
  granted: boolean;
  source: string | null;
  proof: string | null;
  changed_at: string | null;
};

export type CustomerConsentRecord = {
  id: string;
  channel: ConsentChannel;
  granted: boolean;
  source: string;
  proof?: string | null;
  changed_by_type?: string | null;
  changed_by_id?: string | null;
  created_at?: string | null;
};

export type CustomerConsentsPayload = {
  latest: Record<ConsentChannel, ConsentSnapshot>;
  history: CustomerConsentRecord[];
};

export type TimelineItemType = "communication" | "note" | "audit";

export type TimelineItem = {
  id: string;
  type: TimelineItemType;
  occurred_at: string;
  title: string;
  summary?: string | null;
  meta: Record<string, unknown>;
};

export type ConsentInput = {
  channel: ConsentChannel;
  granted: boolean;
  source: string;
  proof?: string;
};
