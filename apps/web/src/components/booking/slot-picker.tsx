"use client";

const ZONE = "Europe/Berlin";

export type BookingService = { id: string; name: string; duration_minutes: number };
export type BookingSlot = { starts_at: string; resource_id: string; resource_name: string };

export const slotDay = (value: string) =>
  new Date(value).toLocaleDateString("de-DE", { timeZone: ZONE, weekday: "long", day: "numeric", month: "long" });

export const slotTime = (value: string) => new Date(value).toLocaleTimeString("de-DE", { timeZone: ZONE, hour: "2-digit", minute: "2-digit" });

/** The next seven days as query parameters. */
export function slotRange() {
  const from = new Date();

  return `from=${from.toISOString()}&to=${new Date(from.getTime() + 7 * 86_400_000).toISOString()}`;
}

type SlotPickerProps = {
  slots: BookingSlot[] | undefined;
  loading: boolean;
  /** Shown while no service is chosen. */
  hint: string | null;
  value: BookingSlot | null;
  onChange: (slot: BookingSlot) => void;
};

/** Free times as buttons, grouped by day; one per time, whichever lift is free. */
export function SlotPicker({ slots, loading, hint, value, onChange }: SlotPickerProps) {
  if (hint) return <p className="font-medium text-slate-700">{hint}</p>;
  if (loading) return <p className="font-medium text-slate-700">Freie Zeiten werden gesucht…</p>;

  const days = new Map<string, BookingSlot[]>();
  for (const slot of slots ?? []) {
    const day = slotDay(slot.starts_at);
    const list = days.get(day) ?? [];
    if (!list.some((other) => other.starts_at === slot.starts_at)) days.set(day, [...list, slot]);
  }

  if (days.size === 0) return <p className="font-medium text-slate-700">In den nächsten sieben Tagen ist nichts mehr frei.</p>;

  return (
    <div className="space-y-5">
      {[...days].map(([day, times]) => (
        <section key={day} aria-label={day}>
          <h2 className="text-lg font-extrabold tracking-tight">{day}</h2>
          <ul className="mt-2 flex flex-wrap gap-2">
            {times.map((slot) => (
              <li key={slot.starts_at}>
                <button
                  type="button"
                  aria-pressed={value?.starts_at === slot.starts_at}
                  onClick={() => onChange(slot)}
                  className="h-11 rounded-lg bg-slate-100 px-4 font-bold tabular-nums hover:bg-slate-300 aria-pressed:bg-slate-900 aria-pressed:text-white"
                >
                  {slotTime(slot.starts_at)}
                </button>
              </li>
            ))}
          </ul>
        </section>
      ))}
    </div>
  );
}
