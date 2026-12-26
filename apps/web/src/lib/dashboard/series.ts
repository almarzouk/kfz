"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { apiFetchEnvelope } from "@/lib/api";
import type { WorkOrderStatus } from "@/lib/work-orders/types";

export const RANGES = ["7d", "30d", "90d", "12m"] as const;
export type Range = (typeof RANGES)[number];

export type DashboardSeries = {
  range: Range;
  bucket: "day" | "week" | "month";
  from: string;
  to: string;
  previous_from: string;
  revenue: { start: string; end: string; cents: number; previous_cents: number }[];
  by_method: { method: string; cents: number; count: number }[];
  orders: { start: string; end: string; received: number; completed: number }[];
  lifts: { resource_id: string; name: string; booked_minutes: number; capacity_minutes: number; visits: number; percent: number }[];
  services: { service_type: string; count: number; minutes: number }[];
  pipeline: { status: WorkOrderStatus; label: string; count: number; gross_cents: number; oldest_at: string | null }[];
  approvals: {
    id: string;
    number: string;
    status: WorkOrderStatus;
    customer_name: string | null;
    vehicle_plate: string | null;
    vehicle_model: string | null;
    vehicle_color: string | null;
    positions: number;
    gross_cents: number;
    waiting_since: string | null;
  }[];
};

export function useDashboardSeries(range: Range, enabled = true) {
  return useQuery({
    queryKey: ["dashboard", "series", range],
    queryFn: async () => (await apiFetchEnvelope<DashboardSeries>(`/dashboard/series?range=${range}`)).data,
    enabled,
    refetchInterval: 60_000,
    placeholderData: keepPreviousData,
  });
}
