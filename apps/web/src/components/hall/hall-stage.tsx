"use client";

import Link from "next/link";
import { useEffect, useMemo, useState, type ReactNode } from "react";
import { ChevronLeft, ChevronRight, Pause, Play } from "lucide-react";
import { Choice, LicensePlate, Live, ParkedCar, Sheet, carFrom, cn, useNow, useUrlState } from "@werkstattos/ui";
import { DayRibbon, Hall, PlaceLegend } from "@/components/hall/hall";
import { dayToShow, useHall } from "@/lib/hall/hooks";
import { PLACES, busiestMinute, jobAt, type HallBay } from "@/lib/hall/model";
import { CLOSING, OPENING, addDays, clock, dayLabel, localTime, readClock, weekday } from "@/lib/hall/time";

export const agoText = (seconds: number) =>
  seconds < 20 ? "gerade aktualisiert" : seconds < 90 ? "vor 1 Min. aktualisiert" : `vor ${Math.round(seconds / 60)} Min. aktualisiert`;

type HallStageProps = {
  title: string;
  actions?: ReactNode;
  /** Offers "Nur meine" for the signed-in mechanic. */
  userId?: string;
  /** Set when the day changes, for charts that follow the hall. */
  onDay?: (day: string) => void;
};

/** The live hall with its controls: day, clock, lift, everything kept in the address. */
export function HallStage({ title, actions, userId, onDay }: HallStageProps) {
  const now = useNow(20_000);
  const current = useMemo(() => (now ? localTime(now) : null), [now]);
  const [dayParam, setDayParam] = useUrlState<string>("tag", "");
  const [clockParam, setClockParam] = useUrlState<string>("zeit", "");
  const [bayParam, setBayParam] = useUrlState<string>("buehne", "");
  const [mineParam, setMineParam] = useUrlState<"alle" | "meine">("auftraege", "alle", ["alle", "meine"]);
  const wanted = /^\d{4}-\d{2}-\d{2}$/.test(dayParam) ? dayParam : null;
  const hall = useHall(wanted ?? current?.day ?? null);

  const workdays = useMemo(() => new Set(hall.jobs.map((job) => job.day)), [hall.jobs]);
  const day = wanted ?? (current ? dayToShow(hall.jobs, current.day, current.minute) : "");
  const jobs = useMemo(
    () => hall.jobs.filter((job) => job.day === day && (mineParam === "alle" || job.userId === userId)),
    [hall.jobs, day, mineParam, userId],
  );

  const today = current?.day === day;
  const open = Boolean(current && today && current.minute >= OPENING && current.minute < CLOSING);
  const asked = readClock(clockParam);
  const [held, setHeld] = useState<{ day: string; minute: number } | null>(null);
  const [playing, setPlaying] = useState(false);
  const best = useMemo(() => busiestMinute(jobs), [jobs]);
  const live = open && asked === null && held?.day !== day;
  const minute = held?.day === day ? held.minute : (asked ?? (open ? current!.minute : best));

  // The address follows the trolley once it rests.
  const resting = held?.day === day && !playing ? clock(held.minute) : null;
  useEffect(() => {
    if (resting === null) return;
    const timer = setTimeout(() => setClockParam(resting), 400);

    return () => clearTimeout(timer);
  }, [resting, setClockParam]);

  useEffect(() => {
    if (day) onDay?.(day);
  }, [day, onDay]);

  const toDay = (next: string) => {
    setPlaying(false);
    setHeld(null);
    setClockParam("");
    setDayParam(next);
  };
  const step = (direction: 1 | -1) => {
    let next = addDays(day, direction);
    // Weekends without work are skipped.
    while (!workdays.has(next) && [0, 6].includes(weekday(next))) next = addDays(next, direction);
    toDay(next);
  };

  const busy = hall.bays.filter((bay) => jobAt(jobs.filter((job) => job.bay === bay.id), minute)).length;
  const [sheet, setSheet] = useState<HallBay | null>(null);
  const loading = !current || (hall.isPending && !hall.data);

  let sentence = "Der Hallenplan wird geladen.";
  const broken = hall.isError && !hall.data;
  if (broken) sentence = "Der Hallenplan ließ sich nicht laden.";
  else if (!loading) {
    const elsewhere = !wanted && !today && workdays.size > 0;
    const why = workdays.has(current.day) && current.minute < CLOSING ? "Alle Bühnen sind wieder frei" : "Gerade geschlossen";
    const lead = elsewhere ? `${why}, ${day > current.day ? "so sieht der nächste Arbeitstag aus" : "so sah der letzte Arbeitstag aus"}. ` : "";
    sentence =
      lead +
      (jobs.length
        ? `Um ${clock(minute)} Uhr sind ${busy} von ${hall.bays.length} Bühnen belegt, ${jobs.length === 1 ? "ein Auto" : `${jobs.length} Autos`} am Tag.`
        : "An diesem Tag steht kein Auftrag im Plan.");
  }

  const bays = hall.bays;
  const focus = bays.some((bay) => bay.id === bayParam) ? bayParam : "";

  return (
    <>
      <div className="stage-head">
        <div className="min-w-0">
          <div className="stage-title">
            <h1>{title}</h1>
            <Live updatedAt={hall.dataUpdatedAt} busy={hall.isFetching} onRefresh={() => void hall.refetch()} ago={agoText} refresh="Hallenplan neu laden" />
          </div>
          <p>{sentence}</p>
        </div>
        <div className="stage-controls">
          <div className="stage-day">
            <button type="button" onClick={() => step(-1)} disabled={!day} aria-label="Ein Tag zurück">
              <ChevronLeft className="size-5" aria-hidden />
            </button>
            <span suppressHydrationWarning>{day ? dayLabel(day) : "…"}</span>
            <button type="button" onClick={() => step(1)} disabled={!day} aria-label="Ein Tag weiter">
              <ChevronRight className="size-5" aria-hidden />
            </button>
          </div>
          <button type="button" className="stage-play" aria-pressed={playing} disabled={!jobs.length} onClick={() => {
            if (!playing) setHeld({ day, minute });
            setPlaying(!playing);
          }}>
            {playing ? <Pause className="size-4" aria-hidden /> : <Play className="size-4" aria-hidden />}
            {playing ? "Anhalten" : "Tag abspielen"}
          </button>
          <button
            type="button"
            className="stage-now"
            aria-pressed={live}
            onClick={() => toDay("")}
          >
            {open || !wanted ? "Jetzt" : "Zurück zum aktuellen Tag"}
          </button>
          {userId ? (
            <Choice
              label="Aufträge"
              value={mineParam}
              onChange={setMineParam}
              options={[
                { value: "alle", label: "Alle Aufträge" },
                { value: "meine", label: "Nur meine" },
              ]}
            />
          ) : null}
          {bays.length > 1 ? (
            <label className="stage-select">
              <span className="vz-sr">Bühne hervorheben</span>
              <select value={focus} onChange={(event) => setBayParam(event.target.value)}>
                <option value="">Alle Bühnen</option>
                {bays.map((bay) => (
                  <option key={bay.id} value={bay.id}>
                    {bay.name}
                  </option>
                ))}
              </select>
            </label>
          ) : null}
          {actions}
        </div>
      </div>

      {loading ? (
        <HallSkeleton />
      ) : broken ? (
        <div role="alert" className="hall-empty concrete">
          <p>Gerade ist nicht zu sehen, was auf den Bühnen steht.</p>
          <button type="button" onClick={() => void hall.refetch()}>
            Noch einmal versuchen
          </button>
        </div>
      ) : bays.length === 0 ? (
        <div className="hall-empty concrete">
          <p>Noch keine Hebebühne angelegt. Unter Termine lassen sich Bühnen und Arbeitsplätze einrichten.</p>
        </div>
      ) : (
        <Hall
          bays={bays}
          jobs={jobs}
          day={day}
          minute={minute}
          live={live}
          focus={focus || null}
          playing={playing}
          onPlaying={setPlaying}
          onMinute={(next) => setHeld({ day, minute: next })}
          onBay={setSheet}
        />
      )}

      <Sheet
        open={sheet !== null}
        onClose={() => setSheet(null)}
        title={sheet?.name ?? ""}
        note={day ? dayLabel(day) : null}
        close="Schließen"
        footer={
          <Link href="/auftraege/plantafel" className="font-bold underline underline-offset-4">
            Woche auf der Plantafel ansehen
          </Link>
        }
      >
        {sheet ? (
          <BayDay
            bay={sheet}
            jobs={jobs.filter((job) => job.bay === sheet.id).sort((a, b) => a.start - b.start)}
            minute={minute}
            onMinute={(next) => {
              setPlaying(false);
              setHeld({ day, minute: next });
            }}
          />
        ) : null}
      </Sheet>
    </>
  );
}

type DayJob = ReturnType<typeof useHall>["jobs"][number];

function BayDay({ bay, jobs, minute, onMinute }: { bay: HallBay; jobs: DayJob[]; minute: number; onMinute: (minute: number) => void }) {
  if (!jobs.length) return <p className="py-6 text-slate-600">Für diesen Tag ist hier nichts geplant.</p>;

  return (
    <>
      <DayRibbon name={bay.name} jobs={jobs} minute={minute} onMove={onMinute} />
      <ul className="mt-5 divide-y divide-slate-200">
        {jobs.map((job) => (
          <li key={job.id} className={cn("flex items-center gap-4 py-4", job.end <= minute && "text-slate-500")}>
            <ParkedCar car={carFrom(job.model, job.color, job.plate)} plate={job.plate} className="!w-24 shrink-0" />
            <div className="min-w-0 flex-1">
              <p className="text-sm font-semibold tabular-nums">
                {clock(job.start)} bis {clock(job.end)}
              </p>
              <p className="font-extrabold leading-snug">{job.title}</p>
              <p className="mt-1 truncate text-sm">
                {job.model}
                {job.customer ? `, ${job.customer}` : ""}
              </p>
              <p className="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                <LicensePlate size="sm">{job.plate}</LicensePlate>
                <span className="inline-flex items-center gap-1.5">
                  <i className="size-2.5 rounded-full" style={{ background: PLACES[job.place].color }} aria-hidden />
                  {PLACES[job.place].label}
                </span>
                {job.orderId ? (
                  <Link href={`/auftraege/${job.orderId}`} className="font-bold text-slate-900 underline underline-offset-4">
                    {job.orderNumber ?? "Auftrag"} öffnen
                  </Link>
                ) : null}
              </p>
            </div>
          </li>
        ))}
      </ul>
      <PlaceLegend className="mt-4" />
    </>
  );
}

function HallSkeleton() {
  return (
    <div className="hall" aria-hidden>
      <div className="hall-windows" />
      <div className="hall-rail" />
      <div className="hall-bays" data-bays="4">
        {[1, 2, 3, 4].map((bay) => (
          <div key={bay} className="hall-bay">
            <div className="hall-art">
              <div className="hall-ghost" />
            </div>
            <div className="hall-sign h-[178px]" />
          </div>
        ))}
      </div>
    </div>
  );
}
