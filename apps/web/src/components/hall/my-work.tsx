"use client";

import { useMemo } from "react";
import { Panel, RankBars, Trend, useNow, useUrlState } from "@werkstattos/ui";
import { useHall } from "@/lib/hall/hooks";
import { serviceLabel } from "@/lib/hall/services";
import { addDays, dayLabel, localTime, weekday } from "@/lib/hall/time";

const hours = (minutes: number) => `${(minutes / 60).toLocaleString("de-DE", { maximumFractionDigits: 1 })} Std.`;

/** For the people on the floor: how the working days around the shown day are filled, and with what. */
export function MyWork({ userId }: { userId?: string }) {
  const now = useNow(60_000);
  const [picked, setPicked] = useUrlState<string>("tag", "");
  const [scope] = useUrlState<"alle" | "meine">("auftraege", "alle", ["alle", "meine"]);
  const today = now ? localTime(now).day : null;
  const { jobs } = useHall(/^\d{4}-\d{2}-\d{2}$/.test(picked) ? picked : today);

  const mine = useMemo(() => jobs.filter((job) => scope === "alle" || job.userId === userId), [jobs, scope, userId]);
  const days = useMemo(() => {
    const all = jobs.map((job) => job.day).sort();
    const list: string[] = [];
    for (let day = all[0]; day && day <= all[all.length - 1]; day = addDays(day, 1)) if (weekday(day) % 6 !== 0) list.push(day);

    return list;
  }, [jobs]);
  const services = useMemo(() => {
    const count = new Map<string, { visits: number; minutes: number }>();
    for (const job of mine) {
      const label = serviceLabel(job.service);
      const entry = count.get(label) ?? { visits: 0, minutes: 0 };
      count.set(label, { visits: entry.visits + 1, minutes: entry.minutes + job.end - job.start });
    }

    return [...count].sort(([, a], [, b]) => b.minutes - a.minutes).slice(0, 7);
  }, [mine]);

  if (days.length === 0) return null;
  const minutes = days.map((day) => mine.filter((job) => job.day === day).reduce((sum, job) => sum + job.end - job.start, 0));
  const visits = days.map((day) => mine.filter((job) => job.day === day).length);

  return (
    <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
      <Panel
        className="lg:col-span-7"
        title={scope === "meine" ? "Meine Stunden auf der Bühne" : "Stunden auf der Bühne"}
        note="Gebuchte Zeit je Arbeitstag. Ein Klick zeigt den Tag in der Halle."
        table={{ head: ["Tag", "Autos", "Gebucht"], rows: days.map((day, i) => [dayLabel(day), visits[i], hours(minutes[i])]) }}
      >
        <Trend
          label="Gebuchte Stunden je Arbeitstag"
          x={days.map((day) => dayLabel(day, "short"))}
          xLong={days.map((day, i) => `${dayLabel(day)}, ${visits[i]} ${visits[i] === 1 ? "Auto" : "Autos"}`)}
          kind="bar"
          height={250}
          format={(value) => `${value.toLocaleString("de-DE", { maximumFractionDigits: 2 })} Std.`}
          onPick={(i) => {
            setPicked(days[i]);
            window.scrollTo({ top: 0, behavior: "smooth" });
          }}
          series={[{ key: "hours", label: "Gebucht", color: "var(--viz-1)", values: minutes.map((value) => value / 60) }]}
        />
      </Panel>
      <Panel
        className="lg:col-span-5"
        title="Was ansteht"
        note={`Arbeiten von ${dayLabel(days[0], "short")} bis ${dayLabel(days[days.length - 1], "short")}, nach Zeit`}
        table={{ head: ["Arbeit", "Autos", "Zeit"], rows: services.map(([label, entry]) => [label, entry.visits, hours(entry.minutes)]) }}
      >
        <RankBars
          format={hours}
          parts={services.map(([label, entry]) => ({ key: label, label, value: entry.minutes, note: entry.visits === 1 ? "1 Auto" : `${entry.visits} Autos`, color: "var(--viz-2)" }))}
        />
      </Panel>
    </div>
  );
}
