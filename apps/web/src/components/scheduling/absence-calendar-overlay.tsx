"use client";

import type { Availability } from "@/lib/team/types";

type AbsenceCalendarOverlayProps = {
  absences: Availability[];
};

export function AbsenceCalendarOverlay({ absences }: AbsenceCalendarOverlayProps) {
  if (absences.length === 0) {
    return null;
  }

  return (
    <div className="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3">
      <p className="text-xs font-semibold uppercase tracking-wide text-amber-800">
        Abwesenheiten im Zeitraum
      </p>
      <div className="mt-2 flex flex-wrap gap-2">
        {absences.map((absence) => (
          <span
            key={absence.id}
            className="inline-flex min-h-8 items-center rounded-lg border border-amber-200 bg-white px-3 text-xs font-medium text-amber-900"
            style={{
              borderLeftWidth: 4,
              borderLeftColor: absence.employee_color ?? "#f59e0b",
            }}
          >
            {absence.employee_name ?? "Mitarbeiter"} · {absence.kind_label} ·{" "}
            {absence.starts_on}
            {absence.ends_on !== absence.starts_on ? ` – ${absence.ends_on}` : ""}
          </span>
        ))}
      </div>
    </div>
  );
}
