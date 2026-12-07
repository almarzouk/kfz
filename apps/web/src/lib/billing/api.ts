import { apiFetch, apiFetchEnvelope, ensureCsrfCookie, getApiBaseUrl } from "@/lib/api";
import type {
  BillingDocument,
  BillingDocumentListFilters,
  BillingDocumentType,
  BillingDocumentUpdateInput,
  PaginatedBillingDocuments,
} from "@/lib/billing/types";

export const billingKeys = {
  all: ["billing-documents"] as const,
  list: (filters: BillingDocumentListFilters) =>
    [...billingKeys.all, "list", filters] as const,
  detail: (id: string) => [...billingKeys.all, "detail", id] as const,
};

function buildQuery(filters: BillingDocumentListFilters): string {
  const params = new URLSearchParams();

  if (filters.type) params.set("type", filters.type);
  if (filters.status) params.set("status", filters.status);
  if (filters.page) params.set("page", String(filters.page));
  if (filters.per_page) params.set("per_page", String(filters.per_page));

  const query = params.toString();

  return query ? `?${query}` : "";
}

export async function fetchBillingDocuments(
  filters: BillingDocumentListFilters = {},
): Promise<PaginatedBillingDocuments> {
  const response = await fetch(
    `${getApiBaseUrl()}/billing-documents${buildQuery(filters)}`,
    {
      credentials: "include",
      headers: { Accept: "application/json" },
    },
  );

  if (!response.ok) {
    throw new Error("Failed to load billing documents");
  }

  return response.json() as Promise<PaginatedBillingDocuments>;
}

export async function fetchBillingDocument(id: string): Promise<BillingDocument> {
  return apiFetch<BillingDocument>(`/billing-documents/${id}`);
}

export async function updateBillingDocument(
  id: string,
  input: BillingDocumentUpdateInput,
): Promise<BillingDocument> {
  const envelope = await apiFetchEnvelope<BillingDocument>(`/billing-documents/${id}`, {
    method: "PATCH",
    body: JSON.stringify(input),
  });

  return envelope.data;
}

export async function finalizeBillingDocument(id: string): Promise<BillingDocument> {
  const envelope = await apiFetchEnvelope<BillingDocument>(
    `/billing-documents/${id}/finalize`,
    { method: "POST" },
  );

  return envelope.data;
}

export async function sendBillingDocument(id: string): Promise<BillingDocument> {
  const envelope = await apiFetchEnvelope<BillingDocument>(`/billing-documents/${id}/send`, {
    method: "POST",
  });

  return envelope.data;
}

export async function createBillingDocumentFromWorkOrder(
  workOrderId: string,
  type: BillingDocumentType,
): Promise<BillingDocument> {
  await ensureCsrfCookie();

  const envelope = await apiFetchEnvelope<BillingDocument>(
    `/billing-documents/from-work-order/${workOrderId}`,
    {
      method: "POST",
      body: JSON.stringify({ type }),
    },
  );

  return envelope.data;
}

export function billingPreviewHtmlUrl(id: string): string {
  return `${getApiBaseUrl()}/billing-documents/${id}/preview.html`;
}

export function billingPreviewPdfUrl(id: string): string {
  return `${getApiBaseUrl()}/billing-documents/${id}/preview.pdf`;
}

export function billingPdfUrl(id: string): string {
  return `${getApiBaseUrl()}/billing-documents/${id}/pdf`;
}

export async function openBillingPdf(id: string): Promise<void> {
  const response = await fetch(billingPdfUrl(id), {
    credentials: "include",
    headers: { Accept: "application/pdf" },
  });

  if (!response.ok) {
    throw new Error("PDF konnte nicht geladen werden.");
  }

  const blob = await response.blob();
  const objectUrl = URL.createObjectURL(
    new Blob([blob], { type: "application/pdf" }),
  );
  window.open(objectUrl, "_blank", "noopener,noreferrer");
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000);
}

export function formatBillingCents(cents: number): string {
  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}
