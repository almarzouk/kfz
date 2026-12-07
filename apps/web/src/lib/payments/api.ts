import { apiFetch, apiFetchEnvelope, ensureCsrfCookie, getApiBaseUrl } from "@/lib/api";
import { formatBillingCents } from "@/lib/billing/api";
import type { PaginatedPayments, PaymentMethod, ReceivablesAgingReport } from "@/lib/payments/types";

export const paymentKeys = {
  all: ["payments"] as const,
  list: () => [...paymentKeys.all, "list"] as const,
  aging: () => [...paymentKeys.all, "aging"] as const,
};

export { formatBillingCents };

export async function fetchPayments(): Promise<PaginatedPayments> {
  const response = await fetch(`${getApiBaseUrl()}/payments?per_page=50`, {
    credentials: "include",
    headers: { Accept: "application/json" },
  });

  if (!response.ok) {
    throw new Error("Failed to load payments");
  }

  return response.json() as Promise<PaginatedPayments>;
}

export async function fetchReceivablesAging(): Promise<ReceivablesAgingReport> {
  return apiFetch<ReceivablesAgingReport>("/receivables/aging");
}

export type RecordPaymentInput = {
  method: PaymentMethod;
  amount_cents: number;
  paid_at: string;
  reference?: string;
};

export async function recordPayment(documentId: string, input: RecordPaymentInput) {
  await ensureCsrfCookie();

  return apiFetchEnvelope(`/billing-documents/${documentId}/payments`, {
    method: "POST",
    body: JSON.stringify(input),
  });
}

export async function createDunning(documentId: string, level: number, feeCents?: number) {
  await ensureCsrfCookie();

  return apiFetchEnvelope(`/billing-documents/${documentId}/dunning`, {
    method: "POST",
    body: JSON.stringify({ level, fee_cents: feeCents }),
  });
}
