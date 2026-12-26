"use client";

import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { Button, LicensePlate, PageHeader, ParkedCar, Skeleton, carFrom, useNow, useUrlState } from "@werkstattos/ui";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { PlaceLegend } from "@/components/hall/hall";
import { PlantafelGrid } from "@/components/scheduling/plantafel-grid";
import { useHall } from "@/lib/hall/hooks";
import { addDays, dayLabel, localTime } from "@/lib/hall/time";

export default function PlantafelPage() {
  return (
    <FeatureGate feature="plantafel" fallback={<UpsellCard feature="plantafel" />}>
      <Plantafel />
    </FeatureGate>
  );
}

function Plantafel() {
  const now = useNow(60_000);
  const today = now ? localTime(now).day : null;
  const [picked, setPicked] = useUrlState<string>("ab", "");
  const first = /^\d{4}-\d{2}-\d{2}$/.test(picked) ? picked : today;
  const { bays, jobs, waiting, absences, isLoading } = useHall(first);
  const days = first ? Array.from({ length: 7 }, (_, i) => addDays(first, i)) : [];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Plantafel"
        description="Termine auf eine andere Bühne oder einen anderen Tag ziehen."
        actions={
          first ? (
            <div className="flex items-center gap-2">
              <Button variant="secondary" size="icon" aria-label="Eine Woche zurück" onClick={() => setPicked(addDays(first, -7))}>
                <ChevronLeft className="size-5" />
              </Button>
              <span className="min-w-40 text-center text-sm font-bold tabular-nums">
                {dayLabel(first, "short")} bis {dayLabel(addDays(first, 6), "short")}
              </span>
              <Button variant="secondary" size="icon" aria-label="Eine Woche weiter" onClick={() => setPicked(addDays(first, 7))}>
                <ChevronRight className="size-5" />
              </Button>
              <Button variant="secondary" disabled={first === today} onClick={() => setPicked("")}>
                Ab heute
              </Button>
            </div>
          ) : null
        }
      />
      <PlaceLegend />

      {isLoading || !first ? (
        <Skeleton className="h-[480px] w-full rounded-xl" />
      ) : (
        <PlantafelGrid bays={bays} jobs={jobs} days={days} />
      )}

      {absences.length > 0 ? (
        <section className="rounded-xl bg-white p-5">
          <h2 className="text-lg font-extrabold tracking-tight">Abwesend</h2>
          <ul className="mt-2 flex flex-wrap gap-x-8 gap-y-1 text-sm font-medium">
            {absences.map((absence) => (
              <li key={`${absence.employee_name}-${absence.starts_on}`}>
                {absence.employee_name}, {dayLabel(absence.starts_on.slice(0, 10), "short")} bis {dayLabel(absence.ends_on.slice(0, 10), "short")}
              </li>
            ))}
          </ul>
        </section>
      ) : null}

      {waiting.length > 0 ? (
        <section>
          <h2 className="text-lg font-extrabold tracking-tight">Noch ohne Bühne: {waiting.length}</h2>
          <ul className="plan-gate">
            {waiting.map((order) => (
              <li key={order.id}>
                <Link href={`/auftraege/${order.id}`}>
                  <ParkedCar car={carFrom(order.vehicle_label, order.vehicle_color, order.vehicle_plate)} plate={order.vehicle_plate} />
                  <span>
                    {order.vehicle_plate ? <LicensePlate size="sm">{order.vehicle_plate}</LicensePlate> : null}
                    <b>{order.customer_name}</b>
                    <small>{order.number}</small>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      ) : null}
    </div>
  );
}
