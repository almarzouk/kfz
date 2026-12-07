import { apiFetch } from "@/lib/api";
import type { PlatformBillingSummary } from "@/lib/platform-billing/types";

export const platformBillingKeys = {
  summary: ["platform", "billing"] as const,
};

export async function fetchPlatformBillingSummary(): Promise<PlatformBillingSummary> {
  return apiFetch<PlatformBillingSummary>("/platform/billing");
}

export async function createCheckoutSession(input: {
  plan_key: string;
  cycle: "monthly" | "yearly";
}): Promise<{ url: string; session_id: string }> {
  return apiFetch<{ url: string; session_id: string }>("/platform/billing/checkout", {
    method: "POST",
    body: JSON.stringify(input),
  });
}

export async function createPortalSession(): Promise<{ url: string }> {
  return apiFetch<{ url: string }>("/platform/billing/portal", {
    method: "POST",
  });
}
