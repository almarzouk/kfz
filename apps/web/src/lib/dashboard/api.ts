import { apiFetchEnvelope } from "@/lib/api";
import type { DashboardData } from "@/lib/dashboard/types";

export const dashboardKeys = {
  all: ["dashboard"] as const,
  summary: () => [...dashboardKeys.all, "summary"] as const,
};

export async function fetchDashboard(): Promise<DashboardData> {
  const envelope = await apiFetchEnvelope<DashboardData>("/dashboard");

  return envelope.data;
}

export function formatEuro(cents: number): string {
  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}
