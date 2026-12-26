"use client";

import Link from "next/link";
import { useMemo, useState } from "react";
import { Choice, HallFront, carFrom, useUrlState } from "@werkstattos/ui";
import { ErrorState } from "@/components/states";
import { formatDate, formatNumber } from "@/lib/format";
import { workshopStatus } from "@/lib/labels";
import type { PageMeta, WorkshopSummary } from "@/lib/types";
import type { ApiState } from "@/lib/use-api";

type State = "alle" | "active" | "trialing" | "past_due" | "suspended" | "cancelled";

const STATES: { value: State; label: string }[] = [
  { value: "alle", label: "Alle" },
  { value: "active", label: "Aktiv" },
  { value: "trialing", label: "Testphase" },
  { value: "past_due", label: "Zahlung überfällig" },
  { value: "suspended", label: "Gesperrt" },
  { value: "cancelled", label: "Gekündigt" },
];

const stateOf = (workshop: WorkshopSummary): State => (workshop.is_suspended ? "suspended" : workshop.billing_status);

const doorOf = (workshop: WorkshopSummary) => {
  const state = stateOf(workshop);

  return state === "suspended" || state === "cancelled" ? "shut" : state === "trialing" ? "half" : "open";
};

const CARS = [
  ["VW Golf", "Rot"],
  ["Ford Transit", "Weiß"],
  ["VW Tiguan", "Blau"],
  ["Opel Corsa", "Gelb"],
  ["Audi A4", "Dunkelgrün"],
] as const;

/** Every workshop of the platform as a hall seen from the street. */
export function PlatformYard({ list, plan }: { list: ApiState<WorkshopSummary[], PageMeta>; plan: string }) {
  const [state, setState] = useUrlState<State>("zustand", "alle", STATES.map((option) => option.value));
  const [picked, setPicked] = useState<string | null>(null);
  const all = useMemo(() => list.data ?? [], [list.data]);
  const shown = all.filter(
    (workshop) => (state === "alle" || stateOf(workshop) === state) && (!plan || (workshop.plan?.key ?? "none") === plan),
  );
  const current = shown.find((workshop) => workshop.id === picked) ?? shown[0];
  const options = STATES.map((option) => ({
    ...option,
    count: option.value === "alle" ? all.length : all.filter((workshop) => stateOf(workshop) === option.value).length,
  })).filter((option) => option.value === "alle" || option.value === state || option.count > 0);

  if (list.error && !list.data) {
    return (
      <div className="yard-sky px-4 py-16">
        <ErrorState error={list.error} onRetry={list.reload} />
      </div>
    );
  }

  return (
    <section aria-labelledby="yard-title" className="yard">
      <div className="yard-bar">
        <h2 id="yard-title">Jede Halle ist eine Werkstatt</h2>
        <p>Tor offen: aktiv. Halb offen: Testphase. Zu: gesperrt oder gekündigt. Ein helles Fenster je Benutzer.</p>
        <Choice label="Zustand" options={options} value={state} onChange={setState} />
      </div>

      <div className="yard-street">
        {!list.data ? (
          <p role="status" className="yard-empty">
            Die Hallen werden geladen…
          </p>
        ) : shown.length === 0 ? (
          <p className="yard-empty">
            {all.length === 0 ? "Noch keine Werkstatt. Hier steht bald die erste Halle." : "Keine Werkstatt mit diesem Filter."}
          </p>
        ) : (
          <ul>
            {shown.map((workshop) => {
              const [model, color] = CARS[all.indexOf(workshop) % CARS.length];

              return (
                <li key={workshop.id}>
                  <button
                    type="button"
                    aria-pressed={workshop.id === current?.id}
                    aria-label={`${workshop.name}, ${workshopStatus(workshop.billing_status, workshop.is_suspended).label}`}
                    onClick={() => setPicked(workshop.id)}
                  >
                    <HallFront
                      name={workshop.name}
                      door={doorOf(workshop)}
                      windows={workshop.users_count}
                      car={carFrom(model, color)}
                      alarm={stateOf(workshop) === "past_due"}
                    />
                  </button>
                </li>
              );
            })}
          </ul>
        )}

        {current ? (
          <div className="yard-card" aria-live="polite">
            <h3>{current.name}</h3>
            <dl>
              <div>
                <dt>Zustand</dt>
                <dd>{workshopStatus(current.billing_status, current.is_suspended).label}</dd>
              </div>
              <div>
                <dt>Tarif</dt>
                <dd>{current.plan?.name ?? "Kein Tarif"}</dd>
              </div>
              <div>
                <dt>Benutzer</dt>
                <dd>{formatNumber(current.users_count)}</dd>
              </div>
              <div>
                <dt>Dabei seit</dt>
                <dd>{formatDate(current.created_at)}</dd>
              </div>
            </dl>
            <Link href={`/werkstaetten/${current.id}`}>Werkstatt öffnen</Link>
          </div>
        ) : null}
      </div>
    </section>
  );
}
