import type { WorkOrderStatus } from "@/lib/work-orders/types";

/** Where an order stands, seen from the hall floor. The colour follows this and nothing else. */
export type Place = "expected" | "inside" | "waiting" | "ready";

export const PLACES: Record<Place, { label: string; color: string; text: string }> = {
  expected: { label: "geplant", color: "#2f7cb0", text: "text-sky-600" },
  inside: { label: "in der Halle", color: "#ff5f0a", text: "text-brand-600" },
  waiting: { label: "wartet auf Freigabe", color: "#f2b600", text: "text-amber-600" },
  ready: { label: "fertig", color: "#1f8f5f", text: "text-emerald-600" },
};

const PLACE_OF: Partial<Record<WorkOrderStatus, Place>> = {
  anfrage: "expected",
  termin_geplant: "expected",
  fahrzeug_angenommen: "inside",
  diagnose: "inside",
  kva_versendet: "waiting",
  freigabe_erhalten: "inside",
  in_arbeit: "inside",
  qualitaetskontrolle: "inside",
  fertig_zur_abholung: "ready",
  abgeschlossen: "ready",
};

export const placeOf = (status?: string | null): Place => PLACE_OF[status as WorkOrderStatus] ?? "expected";

export type HallBay = { id: string; name: string };

export type HallJob = {
  id: string;
  bay: string;
  /** Minutes since midnight, German time. */
  start: number;
  end: number;
  title: string;
  service?: string | null;
  plate?: string | null;
  model?: string | null;
  color?: string | null;
  customer?: string | null;
  place: Place;
  orderId?: string | null;
  orderNumber?: string | null;
  status?: WorkOrderStatus | null;
};

const clamp = (value: number) => Math.min(1, Math.max(0, value));

/** Minutes a car needs to drive in, go up and come down again. */
const DRIVE = 4;
const RISE = 8;

export type Pose = { inside: number; lift: number };

/** Where the car of a job stands at a given minute: driving in, going up, working height, back out. */
export function poseAt(job: Pick<HallJob, "start" | "end">, minute: number): Pose {
  const since = minute - job.start;
  const left = job.end - minute;

  return {
    inside: Math.min(clamp((since + 1) / DRIVE), clamp(left / DRIVE)),
    lift: Math.min(clamp((since - DRIVE) / RISE), clamp((left - DRIVE) / RISE)),
  };
}

export const jobAt = (jobs: HallJob[], minute: number) =>
  jobs.filter((job) => job.start <= minute && minute < job.end).sort((a, b) => b.start - a.start)[0] ?? null;

export const nextJob = (jobs: HallJob[], minute: number) =>
  jobs.filter((job) => job.start > minute).sort((a, b) => a.start - b.start)[0] ?? null;

/** Lifts in use per half hour, for the profile on the crane beam. */
export function occupancy(bays: HallBay[], jobs: HallJob[], from: number, to: number, step = 30): number[] {
  return Array.from({ length: Math.ceil((to - from) / step) }, (_, i) => {
    const middle = from + (i + 0.5) * step;

    return bays.filter((bay) => jobAt(jobs.filter((job) => job.bay === bay.id), middle)).length;
  });
}

/** A minute of the day worth looking at: daylight outside, most lifts busy, cars up in the air. */
export function busiestMinute(jobs: HallJob[], from = 9 * 60 + 15, to = 15 * 60): number {
  let best = 10 * 60 + 15;
  let score = -1;

  for (let minute = from; minute <= to; minute += 15) {
    const value = jobs.reduce((sum, job) => {
      if (minute < job.start || minute >= job.end) return sum;

      return sum + 1 + poseAt(job, minute).lift;
    }, 0);

    if (value > score + 0.01) {
      score = value;
      best = minute;
    }
  }

  return best;
}
