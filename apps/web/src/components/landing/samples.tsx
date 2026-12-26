"use client";

import { useState } from "react";
import { Check } from "lucide-react";
import { HuSticker, LicensePlate, LiftBay, VehicleDamageMap, carFrom, cn, type DamageMarker } from "@werkstattos/ui";
import { PLACES } from "@/lib/hall/model";

const euro = (cents: number) => new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR" }).format(cents / 100);

const POSITIONS = [
  { id: "a", title: "Bremsbeläge vorne", note: "Restdicke 2 mm", cents: 14_280 },
  { id: "b", title: "Bremsscheiben vorne", note: "unter Mindestmaß", cents: 21_390 },
  { id: "c", title: "Bremsflüssigkeit wechseln", note: "alle zwei Jahre", cents: 8_330 },
  { id: "d", title: "Wischerblätter", note: "schlieren", cents: 3_490 },
];

/** The estimate on the customer's phone, and what it changes in the hall. */
export function ApprovalSample() {
  const [picked, setPicked] = useState<string[]>(["a", "b"]);
  const [sent, setSent] = useState(false);
  const total = POSITIONS.filter((position) => picked.includes(position.id)).reduce((sum, position) => sum + position.cents, 0);
  const place = sent ? PLACES.inside : PLACES.waiting;

  return (
    <div className="sample sample-approval">
      <div className="sample-text">
        <h2>Der Kunde gibt frei, ohne dass jemand telefoniert</h2>
        <p>
          Der Kostenvoranschlag kommt als Link aufs Handy. Der Kunde entscheidet Position für Position, und die Bühne weiß im
          selben Moment Bescheid.
        </p>
        <p className="sample-tag">Beispiel zum Ausprobieren</p>
      </div>

      <div className="phone">
        <div className="phone-screen">
          <p className="phone-head">
            <b>Kostenvoranschlag</b>
            <LicensePlate size="sm">EL-N 8</LicensePlate>
          </p>
          <ul>
            {POSITIONS.map((position) => {
              const on = picked.includes(position.id);

              return (
                <li key={position.id}>
                  <button
                    type="button"
                    aria-pressed={on}
                    disabled={sent}
                    onClick={() => setPicked(on ? picked.filter((id) => id !== position.id) : [...picked, position.id])}
                  >
                    <i aria-hidden>{on ? <Check className="size-4" strokeWidth={3.5} /> : null}</i>
                    <span>
                      {position.title}
                      <small>{position.note}</small>
                    </span>
                    <b>{euro(position.cents)}</b>
                  </button>
                </li>
              );
            })}
          </ul>
          <p className="phone-sum">
            <span>{sent ? "Freigegeben" : "Ausgewählt"}</span>
            <b aria-live="polite">{euro(total)}</b>
          </p>
          <button type="button" className="phone-send" disabled={!sent && picked.length === 0} onClick={() => setSent(!sent)}>
            {sent ? "Noch einmal von vorn" : `${picked.length} ${picked.length === 1 ? "Position" : "Positionen"} freigeben`}
          </button>
        </div>
      </div>

      <div className="sample-bay">
        <LiftBay number={3} car={carFrom("Toyota Yaris", "Rot")} plate="EL-N 8" kind="brakes" lift={sent ? 1 : 0} lamp={place.color} animate />
        <p>
          <i style={{ background: place.color }} aria-hidden />
          <b>{sent ? "Freigegeben, es geht los" : "Wartet auf Freigabe"}</b>
          <span>{sent ? `${picked.length} von ${POSITIONS.length} Positionen für ${euro(total)}` : "Bremsen vorne, Bühne 3"}</span>
        </p>
      </div>
    </div>
  );
}

const STEPS = [
  { days: -90, channel: "E-Mail", text: "Die HU ist bald fällig, hier geht es zum Termin." },
  { days: -30, channel: "E-Mail", text: "Noch 30 Tage. Welcher Tag passt?" },
  { days: -7, channel: "SMS", text: "HU in 7 Tagen, Termin mit einem Tipp." },
  { days: 7, channel: "E-Mail", text: "Die HU ist überfällig." },
];

const FIRST = { year: 2026, month: 12 };

/** Reminder rule for the general inspection: 90, 30 and 7 days before, 7 days after. */
export function ReminderSample() {
  const [step, setStep] = useState(4);
  const [booked, setBooked] = useState(-1);
  const index = FIRST.month - 1 + step;
  const year = FIRST.year + Math.floor(index / 12);
  const month = (index % 12) + 1;
  // Due on the last day of the month on the sticker.
  const due = Date.UTC(year, month, 0, 12);
  const show = (days: number) =>
    new Date(due + days * 86_400_000).toLocaleDateString("de-DE", { timeZone: "UTC", day: "numeric", month: "long", year: "numeric" });

  return (
    <div className="sample sample-reminder">
      <div className="sample-text">
        <h2>Die HU vergisst hier niemand</h2>
        <p>
          Vier Nachrichten, die von allein rausgehen. Bucht der Kunde einen Termin, fallen alle weiteren weg. Drehen Sie an der
          Plakette.
        </p>
        <p className="sample-tag">Beispiel mit der Regel aus dem System</p>
      </div>

      <div className="sample-sticker">
        <HuSticker year={year} month={month} />
        <label>
          <span>
            Fällig {new Date(due).toLocaleDateString("de-DE", { timeZone: "UTC", month: "long", year: "numeric" })}
          </span>
          <input
            type="range"
            min={0}
            max={29}
            value={step}
            onChange={(event) => setStep(Number(event.target.value))}
            aria-valuetext={`${month}/${year}`}
          />
        </label>
      </div>

      <ol className="sample-steps">
        {STEPS.map((message, i) => {
          const dropped = booked >= 0 && i > booked;

          return (
            <li key={message.days} data-dropped={dropped || undefined} data-booked={booked === i || undefined}>
              <span className="sample-date">
                <b>{show(message.days)}</b>
                {Math.abs(message.days)} Tage {message.days < 0 ? "vorher" : "danach"}, {message.channel}
              </span>
              <span className="sample-bubble">{dropped ? "Entfällt, der Termin steht." : message.text}</span>
              <button type="button" aria-pressed={booked === i} onClick={() => setBooked(booked === i ? -1 : i)}>
                {booked === i ? "Termin gebucht" : "Kunde bucht jetzt"}
              </button>
            </li>
          );
        })}
      </ol>
    </div>
  );
}

const MARKS: DamageMarker[] = [
  { id: "m1", x: 77, y: 52, view: "left", type: "Kratzer", severity: "minor" },
  { id: "m2", x: 14, y: 62, view: "left", type: "Delle", severity: "moderate" },
];

/** The intake map of the reception, unchanged from the product. */
export function IntakeSample() {
  const [marks, setMarks] = useState<DamageMarker[]>(MARKS);

  return (
    <div className="sample sample-intake">
      <div className="sample-text">
        <h2>Der Kratzer war vorher schon da</h2>
        <p>
          Bei der Annahme wird jeder Schaden auf dem Auto markiert, dazu Fotos, Kilometerstand und Unterschrift. Tippen Sie auf
          die Zeichnung.
        </p>
        <p className="sample-tag">{marks.length} {marks.length === 1 ? "Schaden" : "Schäden"} im Beispielprotokoll</p>
      </div>
      <VehicleDamageMap markers={marks} onChange={setMarks} initialView="left" className={cn("sample-map")} />
    </div>
  );
}
