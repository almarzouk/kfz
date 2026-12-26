"use client";

import Link from "next/link";
import { useMemo } from "react";
import { LiftBay, ParkedCar, carFrom } from "@werkstattos/ui";
import type { useHall } from "@/lib/hall/hooks";
import { PLACES, type Place } from "@/lib/hall/model";
import type { DashboardSeries } from "@/lib/dashboard/series";
import type { WorkOrderStatus } from "@/lib/work-orders/types";

type Station = { label: string; place: Place; statuses: WorkOrderStatus[] };

/** The way of an order across the yard, from the first call to the key handover. */
export const STATIONS: Station[] = [
  { label: "Angefragt", place: "expected", statuses: ["anfrage"] },
  { label: "Termin steht", place: "expected", statuses: ["termin_geplant"] },
  { label: "Angenommen", place: "inside", statuses: ["fahrzeug_angenommen", "diagnose"] },
  { label: "Wartet auf Freigabe", place: "waiting", statuses: ["kva_versendet"] },
  { label: "In Arbeit", place: "inside", statuses: ["freigabe_erhalten", "in_arbeit", "qualitaetskontrolle"] },
  { label: "Bereit zur Abholung", place: "ready", statuses: ["fertig_zur_abholung"] },
];

const euro = (cents: number) =>
  new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR", maximumFractionDigits: 0 }).format(cents / 100);

type YardProps = {
  pipeline: DashboardSeries["pipeline"];
  hall: Pick<ReturnType<typeof useHall>, "jobs" | "waiting">;
};

/** All open orders as cars on the yard, one field per step. */
export function Yard({ pipeline, hall }: YardProps) {
  const cars = useMemo(() => {
    const known = new Map<string, { id: string; status: WorkOrderStatus; plate: string | null; model: string | null; color: string | null }>();
    for (const order of hall.waiting) {
      known.set(order.id, { id: order.id, status: order.status, plate: order.vehicle_plate, model: order.vehicle_label, color: order.vehicle_color });
    }
    for (const job of hall.jobs) {
      if (job.orderId && job.status) {
        known.set(job.orderId, { id: job.orderId, status: job.status, plate: job.plate ?? null, model: job.model ?? null, color: job.color ?? null });
      }
    }

    return [...known.values()];
  }, [hall.jobs, hall.waiting]);

  return (
    <section className="yard" aria-labelledby="yard-title">
      <div className="yard-head">
        <h2 id="yard-title">Der Hof</h2>
        <p>Alle offenen Aufträge, jeder Stellplatz ist ein Schritt.</p>
      </div>
      <ol>
        {STATIONS.map((station) => {
          const rows = pipeline.filter((row) => station.statuses.includes(row.status));
          const count = rows.reduce((sum, row) => sum + row.count, 0);
          const cents = rows.reduce((sum, row) => sum + row.gross_cents, 0);
          const shown = cars.filter((car) => station.statuses.includes(car.status)).slice(0, 3);

          return (
            <li key={station.label}>
              <Link href={`/auftraege?status=${station.statuses.join(",")}`}>
                <span className="yard-cars" data-count={shown.length} aria-hidden>
                  {shown.map((car) => (
                    <ParkedCar key={car.id} car={carFrom(car.model, car.color, car.plate)} plate={car.plate} />
                  ))}
                </span>
                <span className="yard-line" style={{ background: PLACES[station.place].color }} aria-hidden />
                <b>
                  {count}
                  <span className="sr-only"> Aufträge: </span>
                </b>
                <span className="yard-name">{station.label}</span>
                <small>{count ? (cents ? euro(cents) : "noch ohne Betrag") : "Platz frei"}</small>
              </Link>
            </li>
          );
        })}
      </ol>
    </section>
  );
}

/** One empty lift, for places without data. */
export function EmptyBay({ children }: { children: string }) {
  return (
    <div className="flex items-center gap-5 py-2 text-slate-600">
      <div className="w-24 shrink-0" aria-hidden>
        <LiftBay number="" />
      </div>
      <p className="max-w-[36ch]">{children}</p>
    </div>
  );
}
