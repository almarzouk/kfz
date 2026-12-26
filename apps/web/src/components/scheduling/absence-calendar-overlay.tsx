"use client";

import { formatDeDate } from "@/lib/format-date";
import type { Availability } from "@/lib/team/types";

type AbsenceCalendarOverlayProps = {
  absences: Availability[];
};

export function AbsenceCalendarOverlay({ absences }: AbsenceCalendarOverlayProps) {
  if (absences.length === 0) {
    return null;
  }

  return (
    <div className="rounded-xl bg-white px-4 py-3">
      <p className="text-sm font-bold">
        Abwesenheiten im Zeitraum
      </p>
      <div className="mt-2 flex flex-wrap gap-2">
        {absences.map((absence) => (
          <span
            key={absence.id}
            className="inline-flex min-h-8 items-center gap-2 rounded-md bg-slate-100 px-3 text-sm font-medium"
          >
            <i className="size-2.5 rounded-sm" style={{ background: absence.employee_color ?? "#f2b600" }} aria-hidden />
            {absence.employee_name ?? "Mitarbeiter"}, {absence.kind_label}, {formatDeDate(absence.starts_on)}
            {absence.ends_on !== absence.starts_on ? ` bis ${formatDeDate(absence.ends_on)}` : ""}
          </span>
        ))}
      </div>
    </div>
  );
}
