"use client";

import { memo, useCallback, useEffect, useMemo, useRef, useState, type KeyboardEvent, type PointerEvent } from "react";
import { LicensePlate, LiftBay, carFrom, cn, jobKind } from "@werkstattos/ui";
import { PLACES, jobAt, nextJob, occupancy, poseAt, type HallBay, type HallJob } from "@/lib/hall/model";
import { CLOSING, OPENING, clock, daylight, spell, sunPath } from "@/lib/hall/time";

type HallProps = {
  bays: HallBay[];
  jobs: HallJob[];
  /** Calendar day shown, for the light outside. */
  day: string;
  minute: number;
  onMinute: (minute: number) => void;
  /** Set while the picture follows the real clock. */
  live?: boolean;
  /** Bay in focus; the others step back. */
  focus?: string | null;
  onBay?: (bay: HallBay) => void;
  playing?: boolean;
  onPlaying?: (playing: boolean) => void;
  className?: string;
  label?: string;
  /** What a click on a lift does, read out after its name. */
  action?: string;
};

const HOURS = Array.from({ length: (CLOSING - OPENING) / 60 + 1 }, (_, i) => OPENING / 60 + i);
const along = (minute: number) => ((minute - OPENING) / (CLOSING - OPENING)) * 100;
const keep = (minute: number) => Math.min(CLOSING, Math.max(OPENING, minute));

/** Moves the clock through the day while `running`; the whole day takes a quarter of a minute. */
export function useDayPlayer(running: boolean, minute: number, onMinute: (minute: number) => void, onEnd: () => void) {
  const state = useRef({ minute, onMinute, onEnd });
  useEffect(() => {
    state.current = { minute, onMinute, onEnd };
  });

  useEffect(() => {
    if (!running) return;
    let frame = 0;
    let last = performance.now();
    let at = state.current.minute >= CLOSING - 5 ? OPENING : state.current.minute;

    const tick = (now: number) => {
      at += ((now - last) / 1000) * 40;
      last = now;
      if (at >= CLOSING) {
        state.current.onMinute(CLOSING);
        state.current.onEnd();
        return;
      }
      state.current.onMinute(at);
      frame = requestAnimationFrame(tick);
    };
    frame = requestAnimationFrame(tick);

    return () => cancelAnimationFrame(frame);
  }, [running]);
}

/** The workshop from the front: every lift is a bay, the crane trolley above is the time of day. */
export function Hall({ bays, jobs, day, minute, onMinute, live, focus, onBay, playing, onPlaying, className, label = "Hebebühnen im Tagesverlauf", action = "Tagesplan öffnen" }: HallProps) {
  const [held, setHeld] = useState(false);
  const stop = useCallback(() => onPlaying?.(false), [onPlaying]);
  useDayPlayer(Boolean(playing), minute, onMinute, stop);

  const byBay = useMemo(
    () => new Map(bays.map((bay) => [bay.id, jobs.filter((job) => job.bay === bay.id).sort((a, b) => a.start - b.start)])),
    [bays, jobs],
  );
  const busy = bays.filter((bay) => jobAt(byBay.get(bay.id) ?? [], minute)).length;
  const light = daylight(day, minute);

  const move = (next: number) => {
    onPlaying?.(false);
    onMinute(keep(next));
  };

  return (
    <section
      aria-label={label}
      className={cn("hall", (held || playing) && "ws-scrub", className)}
      style={{ "--light": `${Math.round(light * 100)}%` } as React.CSSProperties}
    >
      <Windows day={day} minute={minute} light={light} />
      <CraneRail bays={bays} jobs={jobs} minute={minute} busy={busy} live={live} held={held} onHeld={setHeld} onMove={move} />
      <ul className="hall-bays" data-bays={bays.length}>
        {bays.map((bay, i) => (
          <Bay
            key={bay.id}
            bay={bay}
            number={i + 1}
            jobs={byBay.get(bay.id) ?? []}
            minute={minute}
            faded={Boolean(focus) && focus !== bay.id}
            onOpen={onBay}
            action={action}
            onMove={move}
          />
        ))}
      </ul>
    </section>
  );
}

/** High factory windows: the sky shows which time of day the trolley stands at. */
const Windows = memo(function Windows({ day, minute, light }: { day: string; minute: number; light: number }) {
  const sun = sunPath(day, minute);
  const low = 1 - Math.abs(light - 0.5) * 2;

  return (
    <div className="hall-windows" aria-hidden style={{ "--low": `${Math.round(low * 100)}%` } as React.CSSProperties}>
      {sun > -0.04 && sun < 1.04 ? (
        <i className="hall-sun" style={{ left: `${8 + sun * 84}%`, top: `${92 - Math.sin(Math.max(0, Math.min(1, sun)) * Math.PI) * 66}%` }} />
      ) : null}
      <svg viewBox="0 0 1200 60" preserveAspectRatio="none" className="hall-skyline">
        <path d="M0 60V40h70l26-16 26 16h48V30h64v10h40l34-20 34 20h30V26h18v-14h10v14h40v14h90l22-13 22 13h60V33h90v7h42l30-18 30 18h54V28h72v12h36l24-14 24 14h70V31h60v9h64v20z" />
      </svg>
      <span className="hall-mullions" />
    </div>
  );
});

type RailProps = {
  bays: HallBay[];
  jobs: HallJob[];
  minute: number;
  busy: number;
  live?: boolean;
  held: boolean;
  onHeld: (held: boolean) => void;
  onMove: (minute: number) => void;
};

function CraneRail({ bays, jobs, minute, busy, live, held, onHeld, onMove }: RailProps) {
  const track = useRef<HTMLDivElement>(null);
  const profile = useMemo(() => occupancy(bays, jobs, OPENING, CLOSING), [bays, jobs]);

  const read = (event: PointerEvent) => {
    const box = track.current!.getBoundingClientRect();
    const raw = OPENING + ((event.clientX - box.left) / box.width) * (CLOSING - OPENING);

    return keep(Math.round(raw / 5) * 5);
  };

  const onKeyDown = (event: KeyboardEvent) => {
    const step: Record<string, number> = { ArrowRight: 5, ArrowUp: 5, ArrowLeft: -5, ArrowDown: -5, PageUp: 60, PageDown: -60 };
    if (event.key in step) onMove(Math.round(minute / 5) * 5 + step[event.key]);
    else if (event.key === "Home") onMove(OPENING);
    else if (event.key === "End") onMove(CLOSING);
    else return;
    event.preventDefault();
  };

  return (
    <div
      className="hall-rail"
      data-held={held || undefined}
      onPointerDown={(event) => {
        if (event.button !== 0) return;
        event.currentTarget.setPointerCapture(event.pointerId);
        onHeld(true);
        onMove(read(event));
      }}
      onPointerMove={(event) => held && onMove(read(event))}
      onPointerUp={() => onHeld(false)}
      onPointerCancel={() => onHeld(false)}
    >
      <div className="hall-track" ref={track}>
        <div className="hall-profile" aria-hidden>
          {profile.map((count, i) => (
            <i key={i} style={{ height: `${(count / Math.max(1, bays.length)) * 100}%` }} />
          ))}
        </div>
        {HOURS.map((hour) => (
          <span key={hour} className="hall-hour" style={{ left: `${along(hour * 60)}%` }} aria-hidden>
            {hour}
          </span>
        ))}
        <div
          role="slider"
          tabIndex={0}
          aria-label="Uhrzeit"
          aria-valuemin={OPENING}
          aria-valuemax={CLOSING}
          aria-valuenow={Math.round(minute)}
          aria-valuetext={`${clock(minute)} Uhr, ${busy} von ${bays.length} Bühnen belegt`}
          onKeyDown={onKeyDown}
          className="hall-trolley"
          style={{ left: `${along(minute)}%` }}
        >
          <b>{clock(minute)}</b>
          {live ? <small>jetzt</small> : null}
          <svg viewBox="0 0 24 30" aria-hidden className="hall-hook">
            <path d="M12 0V13" stroke="#1c2120" strokeWidth="2" />
            <path d="M12 13q-1 4 3 5.500 3.500 1.800 1.500 5-2.200 3-6 1.200-2.600-1.300-2.500-4" fill="none" stroke="#1c2120" strokeWidth="2.800" strokeLinecap="round" />
          </svg>
        </div>
      </div>
    </div>
  );
}

type BayProps = {
  bay: HallBay;
  number: number;
  jobs: HallJob[];
  minute: number;
  faded: boolean;
  onOpen?: (bay: HallBay) => void;
  action: string;
  onMove: (minute: number) => void;
};

function Bay({ bay, number, jobs, minute, faded, onOpen, action, onMove }: BayProps) {
  const job = jobAt(jobs, minute);
  const next = nextJob(jobs, minute);
  const pose = job ? poseAt(job, minute) : null;
  const place = job ? PLACES[job.place] : null;
  const art = (
    <LiftBay
      number={number}
      car={job ? carFrom(job.model, job.color, job.plate) : null}
      plate={job?.plate}
      kind={jobKind(job?.service)}
      lift={pose?.lift ?? 0}
      inside={pose?.inside ?? 0}
      lamp={place?.color ?? "#aab3b0"}
      animate
    />
  );

  return (
    <li className="hall-bay" data-faded={faded || undefined}>
      {onOpen ? (
        <button type="button" className="hall-art" onClick={() => onOpen(bay)}>
          {art}
          <span className="sr-only">{`${bay.name}: ${action}`}</span>
        </button>
      ) : (
        <div className="hall-art">{art}</div>
      )}

      <div className="hall-sign">
        <div className="hall-sign-top">
          <span className="hall-name">{bay.name}</span>
          <span className="hall-place">
            <i style={{ background: place?.color ?? "#aab3b0" }} aria-hidden />
            {place?.label ?? "frei"}
          </span>
        </div>
        {job ? (
          <>
            <p className="hall-title">{job.title}</p>
            <p className="hall-line">
              {job.plate ? <LicensePlate size="sm">{job.plate}</LicensePlate> : null}
              <span>{job.model ?? job.customer}</span>
            </p>
            <p className="hall-until">
              <span>
                bis {clock(job.end)}
                <span className="hall-comma">, </span>
              </span>
              <span>noch {spell(job.end - minute)}</span>
            </p>
          </>
        ) : (
          <>
            <p className="hall-title">{next ? `Frei bis ${clock(next.start)}` : "Frei bis Feierabend"}</p>
            <p className="hall-line">{next?.plate ? <LicensePlate size="sm">{next.plate}</LicensePlate> : null}<span>{next ? next.title : "Kein weiterer Auftrag"}</span></p>
            <p className="hall-until">{next ? `beginnt in ${spell(next.start - minute)}` : "Platz für einen spontanen Kunden"}</p>
          </>
        )}
        <DayRibbon name={bay.name} jobs={jobs} minute={minute} onMove={onMove} />
      </div>
    </li>
  );
}

/** The day of one lift. A click on a job moves the clock to it. */
export function DayRibbon({ name, jobs, minute, onMove }: { name: string; jobs: HallJob[]; minute: number; onMove: (minute: number) => void }) {
  return (
    // Short jobs are only a few pixels wide on a phone, so a tap anywhere on the day counts.
    // The slider above does the same for the keyboard.
    <div
      className="hall-ribbon"
      onClick={(event) => {
        if (event.target instanceof HTMLButtonElement) return;
        const { left, width } = event.currentTarget.getBoundingClientRect();
        const share = Math.min(1, Math.max(0, (event.clientX - left) / width));
        onMove(Math.round((OPENING + share * (CLOSING - OPENING)) / 5) * 5);
      }}
    >
      <ul aria-label={`Aufträge auf ${name}`}>
        {jobs.map((job) => {
          const from = Math.max(OPENING, job.start);
          const to = Math.min(CLOSING, job.end);
          if (to <= from) return null;

          return (
            <li key={job.id} style={{ left: `${along(from)}%`, width: `${along(to) - along(from)}%` }}>
              <button
                type="button"
                title={`${clock(job.start)} bis ${clock(job.end)} · ${job.title}${job.plate ? ` · ${job.plate}` : ""}`}
                aria-label={`${clock(job.start)} ${job.title}${job.plate ? `, ${job.plate}` : ""}`}
                onClick={() => onMove(Math.round((from + to) / 2))}
                style={{ background: PLACES[job.place].color }}
                data-on={(job.start <= minute && minute < job.end) || undefined}
              />
            </li>
          );
        })}
      </ul>
      <i className="hall-needle" style={{ left: `${along(minute)}%` }} aria-hidden />
    </div>
  );
}

/** The four colours of the hall, spelled out. */
export function PlaceLegend({ className }: { className?: string }) {
  return (
    <ul className={cn("hall-legend", className)} aria-label="Farben">
      {Object.values(PLACES).map((place) => (
        <li key={place.label}>
          <i style={{ background: place.color }} aria-hidden />
          {place.label}
        </li>
      ))}
    </ul>
  );
}
