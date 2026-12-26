"use client";

import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { useMemo } from "react";
import { apiFetchEnvelope } from "@/lib/api";
import { serviceLabel } from "@/lib/hall/services";
import { placeOf, type HallBay, type HallJob } from "@/lib/hall/model";
import { CLOSING, addDays, instantOf, localTime, weekday } from "@/lib/hall/time";
import type { Appointment } from "@/lib/scheduling/types";
import type { WorkOrderStatus } from "@/lib/work-orders/types";

export type WaitingOrder = {
  id: string;
  number: string;
  status: WorkOrderStatus;
  customer_name: string;
  vehicle_plate: string | null;
  vehicle_label: string | null;
  vehicle_color: string | null;
  created_at: string | null;
};

type HallAppointment = Appointment & { vehicle_color?: string | null; work_order_status?: WorkOrderStatus | null };

type HallPayload = {
  resources: { id: string; name: string; active: boolean; sort: number }[];
  appointments: HallAppointment[];
  unscheduled: WaitingOrder[];
  absences: { employee_name: string | null; starts_on: string; ends_on: string }[];
};

export type DayJob = HallJob & { day: string; userId: string | null };

const REFRESH = 60_000;

function toJob(appointment: HallAppointment): DayJob | null {
  if (!appointment.resource_id || appointment.status === "storniert" || appointment.status === "no_show") return null;
  const start = localTime(appointment.starts_at);
  const end = localTime(appointment.ends_at);

  return {
    id: appointment.id,
    bay: appointment.resource_id,
    day: start.day,
    start: start.minute,
    end: end.day === start.day ? end.minute : 24 * 60,
    title: appointment.title ?? serviceLabel(appointment.service_type),
    service: appointment.service_type,
    plate: appointment.vehicle_plate,
    model: appointment.vehicle_label,
    color: appointment.vehicle_color,
    customer: appointment.customer_display_name,
    place: appointment.work_order_status
      ? placeOf(appointment.work_order_status)
      : appointment.status === "erschienen"
        ? "ready"
        : "expected",
    orderId: appointment.work_order_id,
    orderNumber: appointment.work_order_number,
    status: appointment.work_order_status,
    userId: appointment.assigned_user_id ?? null,
  };
}

/**
 * The hall around a day: Monday of the week before it up to the end of the
 * week after, so that stepping through the days does not wait for the network.
 */
export function useHall(day: string | null, enabled = true) {
  const monday = day ? addDays(day, -((weekday(day) + 6) % 7)) : "";
  const from = monday && instantOf(addDays(monday, -7), 0).toISOString();
  const to = monday && instantOf(addDays(monday, 14), 0).toISOString();

  const query = useQuery({
    queryKey: ["hall", from],
    queryFn: async () => (await apiFetchEnvelope<HallPayload>(`/plantafel?${new URLSearchParams({ from, to })}`)).data,
    enabled: enabled && Boolean(day),
    refetchInterval: REFRESH,
    placeholderData: keepPreviousData,
  });

  const hall = useMemo(() => {
    const bays: HallBay[] = (query.data?.resources ?? [])
      .filter((bay) => bay.active)
      .sort((a, b) => a.sort - b.sort || a.name.localeCompare(b.name, "de"))
      .map((bay) => ({ id: bay.id, name: bay.name }));
    const jobs = (query.data?.appointments ?? []).flatMap((appointment) => toJob(appointment) ?? []);

    return { bays, jobs, waiting: query.data?.unscheduled ?? [], absences: query.data?.absences ?? [] };
  }, [query.data]);

  return { ...query, ...hall };
}

/** Today while a car is still to come or on a lift, otherwise the next day with work, otherwise the last one. */
export function dayToShow(jobs: Pick<DayJob, "day" | "end">[], today: string, minute: number): string {
  if (minute < CLOSING && jobs.some((job) => job.day === today && job.end > minute)) return today;
  const sorted = [...new Set(jobs.map((job) => job.day))].sort();

  return sorted.find((day) => day > today) ?? sorted.filter((day) => day <= today).at(-1) ?? today;
}
