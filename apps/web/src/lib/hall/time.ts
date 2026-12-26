/** The workshop runs on German time, whatever the device says. */
export const WORKSHOP_ZONE = "Europe/Berlin";

export const OPENING = 7 * 60;
export const CLOSING = 18 * 60;

const PARTS = new Intl.DateTimeFormat("en-CA", {
  timeZone: WORKSHOP_ZONE,
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
  hour: "2-digit",
  minute: "2-digit",
  hourCycle: "h23",
});

export type LocalTime = {
  /** Calendar day in Germany, YYYY-MM-DD. */
  day: string;
  /** Minutes since midnight in Germany. */
  minute: number;
};

export function localTime(value: Date | string | number): LocalTime {
  const parts = Object.fromEntries(PARTS.formatToParts(new Date(value)).map((part) => [part.type, part.value]));

  return {
    day: `${parts.year}-${parts.month}-${parts.day}`,
    minute: Number(parts.hour) * 60 + Number(parts.minute),
  };
}

/** The instant at which a German calendar day reaches the given minute. */
export function instantOf(day: string, minute: number): Date {
  const guess = Date.parse(`${day}T00:00:00Z`) + minute * 60_000;
  const seen = localTime(guess);
  const drift = (Date.parse(`${seen.day}T00:00:00Z`) + seen.minute * 60_000 - guess) / 60_000;

  return new Date(guess - drift * 60_000);
}

export function addDays(day: string, days: number): string {
  return new Date(Date.parse(`${day}T12:00:00Z`) + days * 86_400_000).toISOString().slice(0, 10);
}

/** 0 is Sunday. */
export const weekday = (day: string) => new Date(`${day}T12:00:00Z`).getUTCDay();

export const clock = (minute: number) =>
  `${String(Math.floor(minute / 60)).padStart(2, "0")}:${String(Math.floor(minute % 60)).padStart(2, "0")}`;

export function readClock(value: string | null | undefined): number | null {
  const match = /^(\d{1,2}):(\d{2})$/.exec(value ?? "");
  if (!match) return null;
  const minute = Number(match[1]) * 60 + Number(match[2]);

  return minute >= OPENING && minute <= CLOSING ? minute : null;
}

/** "45 Min." or "1 Std. 20 Min." */
export function spell(minutes: number): string {
  const whole = Math.max(0, Math.round(minutes));
  if (whole < 60) return `${whole} Min.`;
  const rest = whole % 60;

  return rest ? `${Math.floor(whole / 60)} Std. ${rest} Min.` : `${whole / 60} Std.`;
}

export const dayLabel = (day: string, style: "long" | "short" = "long") =>
  new Date(`${day}T12:00:00Z`).toLocaleDateString("de-DE", {
    timeZone: "UTC",
    weekday: style,
    day: "numeric",
    month: style === "long" ? "long" : "numeric",
  });

/** Sunrise and sunset per month in northern Germany, minutes of the German clock. */
const SUN: [number, number][] = [
  [505, 985], [460, 1040], [400, 1095], [385, 1205], [325, 1255], [300, 1300],
  [315, 1290], [360, 1240], [412, 1170], [465, 1095], [460, 990], [508, 965],
];

/** 0 is night, 1 is full daylight. */
export function daylight(day: string, minute: number): number {
  const [rise, set] = SUN[Number(day.slice(5, 7)) - 1] ?? SUN[5];
  const ramp = (from: number, to: number) => Math.min(1, Math.max(0, (minute - from) / (to - from)));

  return Math.min(ramp(rise - 35, rise + 45), 1 - ramp(set - 45, set + 35));
}

/** Share of the sun's way from sunrise to sunset; outside 0 to 1 it is below the horizon. */
export function sunPath(day: string, minute: number): number {
  const [rise, set] = SUN[Number(day.slice(5, 7)) - 1] ?? SUN[5];

  return (minute - rise) / (set - rise);
}
