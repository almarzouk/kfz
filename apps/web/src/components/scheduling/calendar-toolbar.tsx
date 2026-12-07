"use client";

import { Button, PageHeader, Tabs } from "@werkstattos/ui";
import { addDays, formatDateInput, formatGermanDate, startOfWeek } from "@/components/scheduling/calendar-utils";

type ViewMode = "day" | "week";

type CalendarToolbarProps = {
  view: ViewMode;
  cursorDate: Date;
  onViewChange: (view: ViewMode) => void;
  onDateChange: (date: Date) => void;
  onCreateClick: () => void;
};

export function CalendarToolbar({
  view,
  cursorDate,
  onViewChange,
  onDateChange,
  onCreateClick,
}: CalendarToolbarProps) {
  const weekStart = startOfWeek(cursorDate);
  const weekEnd = addDays(weekStart, 6);
  const title =
    view === "day"
      ? formatGermanDate(cursorDate, { weekday: "long", day: "2-digit", month: "long", year: "numeric" })
      : `${formatGermanDate(weekStart, { day: "2-digit", month: "short" })} – ${formatGermanDate(weekEnd, {
          day: "2-digit",
          month: "short",
          year: "numeric",
        })}`;

  return (
    <PageHeader
      title="Termine"
      description={title}
      actions={
        <>
          <Tabs
            variant="segmented"
            items={[
              { id: "day", label: "Tag" },
              { id: "week", label: "Woche" },
            ]}
            activeId={view}
            onChange={(id) => onViewChange(id as ViewMode)}
          />
          <input
            type="date"
            className="app-input h-11 w-[148px]"
            value={formatDateInput(cursorDate)}
            onChange={(event) => {
              const next = new Date(`${event.target.value}T12:00:00`);
              if (!Number.isNaN(next.getTime())) {
                onDateChange(next);
              }
            }}
          />
          <Button variant="outline" size="sm" onClick={() => onDateChange(addDays(cursorDate, view === "day" ? -1 : -7))}>
            ←
          </Button>
          <Button variant="outline" size="sm" onClick={() => onDateChange(new Date())}>
            Heute
          </Button>
          <Button variant="outline" size="sm" onClick={() => onDateChange(addDays(cursorDate, view === "day" ? 1 : 7))}>
            →
          </Button>
          <Button size="sm" onClick={onCreateClick}>
            Neuer Termin
          </Button>
        </>
      }
    />
  );
}
