"use client";

import Link from "next/link";
import { useState } from "react";
import { Choice, HuSticker, LicensePlate, LiftBay, carFrom, useNow, useUrlState } from "@werkstattos/ui";
import { PLACES } from "@/lib/hall/model";
import type { PortalStep, PortalVisit } from "@/lib/portal/api";
import { portalDate } from "@/lib/portal/status";

const STEPS: { key: PortalStep; label: string; now: string; text: string; lift: number; lamp: string; kind: "inspection" | "other" }[] = [
  { key: "planned", label: "Termin steht", now: "Ihr Termin steht", text: "Bringen Sie das Auto zur vereinbarten Zeit vorbei.", lift: 0, lamp: PLACES.expected.color, kind: "other" },
  { key: "inspection", label: "Prüfung", now: "Ihr Auto wird geprüft", text: "Wir sehen nach, was nötig ist, und schicken Ihnen danach den Kostenvoranschlag.", lift: 0.62, lamp: PLACES.inside.color, kind: "inspection" },
  { key: "approval", label: "Ihre Freigabe", now: "Wir warten auf Ihre Freigabe", text: "Der Kostenvoranschlag ist per Nachricht unterwegs. Ohne Ihr Ja fangen wir nicht an.", lift: 0, lamp: PLACES.waiting.color, kind: "other" },
  { key: "work", label: "In Arbeit", now: "Ihr Auto ist auf der Bühne", text: "Die Arbeit läuft. Wir melden uns, sobald alles fertig ist.", lift: 1, lamp: PLACES.inside.color, kind: "other" },
  { key: "pickup", label: "Abholbereit", now: "Ihr Auto ist fertig", text: "Sie können es zu den Öffnungszeiten abholen.", lift: 0, lamp: PLACES.ready.color, kind: "other" },
];

function Hu({ date }: { date: string | null }) {
  const now = useNow(3_600_000);
  if (!date || !now) return null;
  const month = new Date(`${date}T12:00:00`);
  // The sticker is good until the last day of its month.
  const due = new Date(month.getFullYear(), month.getMonth() + 1, 0, 23);
  const days = Math.round((due.getTime() - now) / 86_400_000);

  return (
    <div className="mycar-hu">
      <HuSticker year={due.getFullYear()} month={due.getMonth() + 1} />
      <p>
        <b>Nächste HU {portalDate(date, { month: "long", year: "numeric" })}</b>
        {days < 0 ? "Überfällig, bitte Termin buchen." : days < 90 ? `Noch ${days} Tage, jetzt Termin buchen.` : `Noch rund ${Math.round(days / 30)} Monate Zeit.`}
      </p>
    </div>
  );
}

/** The own car on the lift, with the five stations of a visit. */
export function MyCar({ visits }: { visits: PortalVisit[] }) {
  const [picked, setPicked] = useUrlState<string>("auto", "");
  const [look, setLook] = useState<PortalStep | null>(null);
  const visit =
    visits.find((entry) => entry.plate === picked) ??
    visits.find((entry) => entry.order && entry.order.step !== "planned") ??
    visits.find((entry) => entry.order) ??
    visits[0];

  if (!visit) {
    return <p className="mycar-none">Für Sie ist noch kein Fahrzeug hinterlegt. Bitte melden Sie sich kurz in der Werkstatt.</p>;
  }

  const current = visit.order?.step ?? (visit.appointment ? "planned" : null);
  const shown = STEPS.find((step) => step.key === (look ?? current));
  const position = STEPS.findIndex((step) => step.key === current);
  const model = [visit.brand, visit.model].filter(Boolean).join(" ");

  return (
    <section className="mycar" aria-labelledby="mycar-title">
      <div className="mycar-stage">
        <LiftBay
          number=""
          car={carFrom(model, visit.color, visit.plate)}
          plate={visit.plate}
          kind={shown?.kind ?? "other"}
          lift={shown?.lift ?? 0}
          lamp={shown?.lamp ?? "#aab3b0"}
          animate
        />
      </div>

      <div className="mycar-side">
        {visits.length > 1 ? (
          <Choice
            label="Fahrzeug"
            options={visits.map((entry) => ({ value: entry.plate, label: entry.plate }))}
            value={visit.plate}
            onChange={(plate) => {
              setLook(null);
              setPicked(plate);
            }}
          />
        ) : null}
        <p className="mycar-plate">
          <LicensePlate size="lg">{visit.plate}</LicensePlate>
          {model || "Fahrzeug"}
        </p>
        <h2 id="mycar-title">{current ? STEPS[position].now : "Gerade nicht bei uns"}</h2>
        <p className="mycar-text" aria-live="polite">
          {look && look !== current ? `Schritt ${STEPS.findIndex((step) => step.key === look) + 1}, ${shown?.label}: ` : ""}
          {shown?.text ?? "Kein offener Auftrag und kein Termin. Den nächsten Termin buchen Sie hier in einer Minute."}
        </p>

        <ol className="mycar-steps">
          {STEPS.map((step, i) => (
            <li key={step.key}>
              <button
                type="button"
                data-state={current === null ? "none" : i < position ? "done" : i === position ? "now" : "next"}
                aria-current={i === position ? "step" : undefined}
                aria-pressed={look === step.key}
                onClick={() => setLook(look === step.key ? null : step.key)}
              >
                <i aria-hidden>{i + 1}</i>
                {step.label}
              </button>
            </li>
          ))}
        </ol>

        <div className="mycar-foot">
          {visit.appointment ? (
            <p>
              <b>
                {new Date(visit.appointment.starts_at).toLocaleString("de-DE", {
                  timeZone: "Europe/Berlin",
                  weekday: "long",
                  day: "numeric",
                  month: "long",
                  hour: "2-digit",
                  minute: "2-digit",
                })}
              </b>
              {visit.appointment.title}
            </p>
          ) : (
            <Link href="/portal/termine" className="mycar-book">
              Termin buchen
            </Link>
          )}
          <Hu date={visit.next_hu_at} />
        </div>
      </div>
    </section>
  );
}
