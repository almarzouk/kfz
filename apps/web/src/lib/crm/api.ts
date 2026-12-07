import { apiFetch, apiFetchEnvelope, getApiBaseUrl } from "@/lib/api";
import type {
  ConsentInput,
  Customer,
  CustomerConsentsPayload,
  CustomerConsentRecord,
  CustomerInput,
  CustomerListFilters,
  CustomerMutationResult,
  PaginatedCustomers,
  TimelineItem,
} from "@/lib/crm/types";

export const crmKeys = {
  all: ["crm"] as const,
  customers: () => [...crmKeys.all, "customers"] as const,
  customerList: (filters: CustomerListFilters) =>
    [...crmKeys.customers(), "list", filters] as const,
  customerDetail: (id: string) => [...crmKeys.customers(), "detail", id] as const,
  customerConsents: (id: string) => [...crmKeys.customers(), "consents", id] as const,
  customerTimeline: (id: string) => [...crmKeys.customers(), "timeline", id] as const,
  duplicateCheck: (phone?: string, mobile?: string, excludeId?: string) =>
    [...crmKeys.customers(), "duplicate", phone, mobile, excludeId] as const,
};

function buildQuery(filters: CustomerListFilters): string {
  const params = new URLSearchParams();

  if (filters.q) {
    params.set("q", filters.q);
  }

  if (filters.type) {
    params.set("type", filters.type);
  }

  if (filters.archived !== undefined) {
    params.set("archived", filters.archived ? "1" : "0");
  }

  if (filters.page) {
    params.set("page", String(filters.page));
  }

  if (filters.per_page) {
    params.set("per_page", String(filters.per_page));
  }

  const query = params.toString();

  return query ? `?${query}` : "";
}

export async function fetchCustomers(
  filters: CustomerListFilters = {},
): Promise<PaginatedCustomers> {
  const response = await fetch(`${getApiBaseUrl()}/customers${buildQuery(filters)}`, {
    credentials: "include",
    headers: { Accept: "application/json" },
  });

  if (!response.ok) {
    throw new Error("Failed to load customers");
  }

  return response.json() as Promise<PaginatedCustomers>;
}

export async function fetchCustomer(id: string): Promise<Customer> {
  return apiFetch<Customer>(`/customers/${id}`);
}

export async function createCustomer(input: CustomerInput): Promise<CustomerMutationResult> {
  const envelope = await apiFetchEnvelope<
    Customer,
    { duplicate_warnings?: Customer[] }
  >("/customers", {
    method: "POST",
    body: JSON.stringify(input),
  });

  return {
    data: envelope.data,
    meta: envelope.meta,
  };
}

export async function updateCustomer(
  id: string,
  input: CustomerInput,
): Promise<CustomerMutationResult> {
  const envelope = await apiFetchEnvelope<
    Customer,
    { duplicate_warnings?: Customer[] }
  >(`/customers/${id}`, {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return {
    data: envelope.data,
    meta: envelope.meta,
  };
}

export async function checkDuplicateCustomers(
  phone?: string,
  mobile?: string,
  excludeId?: string,
): Promise<Customer[]> {
  const params = new URLSearchParams();

  if (phone) {
    params.set("phone", phone);
  }

  if (mobile) {
    params.set("mobile", mobile);
  }

  if (excludeId) {
    params.set("exclude_id", excludeId);
  }

  const query = params.toString();

  return apiFetch<Customer[]>(`/customers/duplicate-check${query ? `?${query}` : ""}`);
}

export async function fetchCustomerConsents(customerId: string): Promise<CustomerConsentsPayload> {
  return apiFetch<CustomerConsentsPayload>(`/customers/${customerId}/consents`);
}

export async function fetchCustomerTimeline(customerId: string): Promise<TimelineItem[]> {
  return apiFetch<TimelineItem[]>(`/customers/${customerId}/timeline`);
}

export async function recordCustomerConsent(
  customerId: string,
  input: ConsentInput,
): Promise<CustomerConsentRecord> {
  const envelope = await apiFetchEnvelope<CustomerConsentRecord>(
    `/customers/${customerId}/consents`,
    {
      method: "POST",
      body: JSON.stringify(input),
    },
  );

  return envelope.data;
}
