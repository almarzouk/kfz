"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useCallback, useState, type CSSProperties, type ReactNode } from "react";
import { Plus } from "lucide-react";
import {
  Button,
  Choice,
  LicensePlate,
  Live,
  Panel,
  ParkedCar,
  RankBars,
  Split,
  Trend,
  carFrom,
  cn,
  countTicks,
  useNow,
  useUrlState,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { HallStage, agoText } from "@/components/hall/hall-stage";
import { EmptyBay, Yard } from "@/components/hall/yard";
import { WorkOrderQuickCreateDialog } from "@/components/work-orders/work-order-quick-create-dialog";
import { useFeatures, usePermissions } from "@/lib/auth/hooks";
import { formatEuro } from "@/lib/dashboard/api";
import { useDashboard } from "@/lib/dashboard/hooks";
import { RANGES, useDashboardSeries, type DashboardSeries, type Range } from "@/lib/dashboard/series";
import type { DashboardData } from "@/lib/dashboard/types";
import { useHall } from "@/lib/hall/hooks";
import { serviceLabel } from "@/lib/hall/services";
import { clock, dayLabel, localTime } from "@/lib/hall/time";
import { AGING, AGING_BUCKETS } from "@/lib/payments/aging";
import { useReceivablesAging } from "@/lib/payments/hooks";
import { paymentMethodLabels, type PaymentMethod } from "@/lib/payments/types";

const RANGE_LABELS: Record<Range, string> = { "7d": "7 Tage", "30d": "30 Tage", "90d": "90 Tage", "12m": "12 Monate" };

const METHOD_COLORS: Record<string, string> = {
  ueberweisung: "var(--viz-2)",
  ec: "var(--viz-1)",
  bar: "var(--viz-3)",
  online: "var(--viz-4)",
  paypal: "var(--viz-5)",
  sepa: "var(--viz-6)",
  verrechnung: "#262c2f",
};

const euro = (cents: number) =>
  new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR", maximumFractionDigits: 0 }).format(cents / 100);
const axisEuro = (cents: number) =>
  Math.abs(cents) >= 100_000 ? `${(cents / 100_000).toLocaleString("de-DE", { maximumFractionDigits: 1 })} T€` : euro(cents);
const plural = (count: number, one: string, many: string) => `${count.toLocaleString("de-DE")} ${count === 1 ? one : many}`;

function slot(bucket: DashboardSeries["bucket"], start: string, end: string): { short: string; long: string } {
  if (bucket === "month") {
    const date = new Date(`${start}T12:00:00Z`);

    return {
      short: date.toLocaleDateString("de-DE", { month: "short", timeZone: "UTC" }),
      long: date.toLocaleDateString("de-DE", { month: "long", year: "numeric", timeZone: "UTC" }),
    };
  }
  const short = `${Number(start.slice(8))}.${Number(start.slice(5, 7))}.`;

  return { short, long: bucket === "day" ? dayLabel(start) : `${short} bis ${Number(end.slice(8))}.${Number(end.slice(5, 7))}.` };
}

/** "seit 3 Tagen" */
function since(iso: string | null, now: number | null): string {
  if (!iso || !now) return "";
  const days = Math.floor((now - Date.parse(iso)) / 86_400_000);
  if (days >= 1) return `seit ${plural(days, "Tag", "Tagen")}`;

  return `seit ${plural(Math.max(1, Math.floor((now - Date.parse(iso)) / 3_600_000)), "Stunde", "Stunden")}`;
}

export function WorkshopDashboard() {
  const permissions = usePermissions();
  const features = useFeatures();
  const can = (permission: string) => permissions.includes(permission);
  const [range, setRange] = useUrlState<Range>("zeitraum", "30d", RANGES);
  const [, setDay] = useUrlState<string>("tag", "");
  const summary = useDashboard();
  const series = useDashboardSeries(range);
  const [createOpen, setCreateOpen] = useState(false);
  const [shownDay, setShownDay] = useState("");
  const hall = useHall(shownDay || null, can("appointments.view"));

  const money = can("reports.view_receivables");
  const desk = !money && can("quotes.manage");
  const data = summary.data;
  const chart = series.data;

  const jump = useCallback(
    (day: string) => {
      setDay(day);
      window.scrollTo({ top: 0, behavior: "smooth" });
    },
    [setDay],
  );

  const failed = (summary.isError && !data) || (series.isError && !chart);
  const reload = () => {
    void series.refetch();
    void summary.refetch();
  };
  const ghost = (key: string, height: number, broken: boolean) => (broken ? null : <PlateGhost key={key} height={height} />);

  const parts = {
    figures: data ? <Figures key="figures" data={data} money={money} orders={chart?.approvals.length ?? 0} /> : ghost("figures", 132, summary.isError),
    revenue: money ? (
      chart ? <RevenuePanel key="revenue" chart={chart} busy={series.isPlaceholderData} /> : ghost("revenue", 400, series.isError)
    ) : null,
    ageing: money ? <AgeingPanel key="ageing" /> : null,
    methods: money && chart ? <MethodsPanel key="methods" chart={chart} /> : null,
    flow: chart ? (
      <FlowPanel key="flow" chart={chart} busy={series.isPlaceholderData} onDay={jump} />
    ) : (
      ghost("flow", 360, series.isError)
    ),
    lifts: chart ? <LiftsPanel key="lifts" chart={chart} /> : null,
    services: chart ? <ServicesPanel key="services" chart={chart} /> : null,
    approvals: chart ? <ApprovalsPanel key="approvals" chart={chart} /> : null,
    today: data ? <TodayPanel key="today" data={data} hall={hall.jobs} /> : null,
    automation: data && can("automation.view") && features.automation_engine !== false ? <AutomationPanel key="automation" data={data} /> : null,
  };

  // The desk starts with what waits for a call, the office with money, the owner with the whole picture.
  // Rows of twelve columns; where a role misses a panel, its neighbour takes the room.
  const rows: [ReactNode, number][][] = desk
    ? [
        [[parts.approvals, 8], [parts.today, 4]],
        [[parts.flow, 7], [parts.services, 5]],
        [[parts.lifts, 5], [parts.automation, 7]],
      ]
    : can("reports.view")
      ? [
          [[parts.revenue, 8], [parts.ageing, 4]],
          [[parts.flow, 5], [parts.lifts, 4], [parts.services, 3]],
          [[parts.approvals, 7], [parts.today, 5]],
          [[parts.methods, 5], [parts.automation, 7]],
        ]
      : [
          [[parts.ageing, 4], [parts.revenue, 8]],
          [[parts.methods, 5], [parts.flow, 7]],
          [[parts.today, 5], [parts.approvals, 7]],
          [[parts.lifts, 5], [parts.services, 7]],
          [[parts.automation, 12]],
        ];

  return (
    <div className="pb-14">
      {can("appointments.view") ? (
        <HallStage
          title="Die Halle"
          onDay={setShownDay}
          actions={
            <Can permission="work_orders.create">
              <Button className="h-11 text-base" onClick={() => setCreateOpen(true)}>
                <Plus className="size-5" aria-hidden />
                Neuer Auftrag
              </Button>
            </Can>
          }
        />
      ) : (
        <div className="stage-head">
          <h1>Die Halle</h1>
        </div>
      )}
      {chart ? <Yard pipeline={chart.pipeline} hall={hall} /> : series.isError ? null : <div className="yard min-h-[270px]" aria-hidden />}

      <div className="shell-main !pb-0">
        <div className="mx-auto max-w-[1480px]">
          <div className="mb-4 flex flex-wrap items-center gap-x-5 gap-y-3">
            <h2 className="mr-auto text-[1.625rem] font-extrabold tracking-tight">Zahlen</h2>
            <div className="max-sm:order-last max-sm:w-full">
              <Choice label="Zeitraum" value={range} onChange={setRange} options={RANGES.map((value) => ({ value, label: RANGE_LABELS[value] }))} />
            </div>
            <Live
              updatedAt={series.dataUpdatedAt}
              busy={series.isFetching || summary.isFetching}
              onRefresh={reload}
              ago={agoText}
              refresh="Zahlen neu laden"
            />
          </div>
          <div className="flex flex-col gap-4">
            {failed ? <LoadError onRetry={reload}>Ein Teil der Zahlen ließ sich nicht laden.</LoadError> : null}
            {parts.figures}
            {rows.map((row, i) => (
              <DashRow key={i} cells={row} />
            ))}
          </div>
        </div>
      </div>

      <WorkOrderQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
    </div>
  );
}

function PlateGhost({ className, height }: { className?: string; height: number }) {
  return <div className={cn("animate-pulse rounded-xl bg-white", className)} style={{ height }} aria-hidden />;
}

function LoadError({ children, onRetry }: { children: string; onRetry: () => void }) {
  return (
    <div role="alert" className="flex flex-wrap items-center gap-x-5 gap-y-3 self-start rounded-xl bg-white px-6 py-5">
      <p className="font-semibold">{children}</p>
      <Button variant="secondary" onClick={onRetry}>
        Noch einmal versuchen
      </Button>
    </div>
  );
}

function DashRow({ cells }: { cells: [ReactNode, number][] }) {
  const shown = cells.filter(([panel]) => panel);
  if (shown.length === 0) return null;

  return (
    <div className="grid grid-cols-1 gap-4 lg:grid-cols-[var(--row)]" style={{ "--row": shown.map(([, span]) => `minmax(0,${span}fr)`).join(" ") } as CSSProperties}>
      {shown.map(([panel]) => panel)}
    </div>
  );
}

/** One steel plate with the four numbers; each leads to its list. */
function Figures({ data, money, orders }: { data: DashboardData; money: boolean; orders: number }) {
  const { kpis, today } = data;
  const change = kpis.revenue_mtd_change_percent;
  const figures = [
    ...(money
      ? [
          {
            label: "Umsatz (Monat)",
            value: euro(kpis.revenue_mtd_cents),
            note: change === null ? "noch kein Vergleich" : `${change > 0 ? "+" : ""}${change.toLocaleString("de-DE")} % zum Vormonat`,
            tone: change === null ? "quiet" : change >= 0 ? "good" : "bad",
            href: "/zahlungen",
          },
        ]
      : []),
    {
      label: "Offene Freigaben",
      value: String(kpis.open_approvals_count),
      note: kpis.open_approvals_urgent_count
        ? `${kpis.open_approvals_urgent_count} davon dringend`
        : kpis.open_approvals_count
          ? orders
            ? `Positionen in ${plural(orders, "Auftrag", "Aufträgen")}`
            : "Positionen warten auf Antwort"
          : "alles beantwortet",
      tone: kpis.open_approvals_urgent_count ? "bad" : kpis.open_approvals_count ? "quiet" : "good",
      href: "/auftraege?freigabe=offen",
    },
    ...(money
      ? [
          {
            label: "Überfällige Rechnungen",
            value: euro(kpis.overdue_invoices_cents),
            note: plural(kpis.overdue_invoices_count, "Rechnung", "Rechnungen"),
            tone: kpis.overdue_invoices_count ? "bad" : "good",
            href: "/rechnungen?status=overdue",
          },
        ]
      : [
          {
            label: "Offene Aufträge",
            value: String(kpis.open_work_orders_count),
            note: "vom Termin bis zur Abholung",
            tone: "quiet",
            href: "/auftraege",
          },
          {
            label: "Bereit zur Abholung",
            value: String(today.ready_for_pickup.length),
            note: today.ready_for_pickup.length ? "Kunden anrufen" : "alles abgeholt",
            tone: today.ready_for_pickup.length ? "quiet" : "good",
            href: "/auftraege?status=fertig_zur_abholung",
          },
        ]),
    {
      label: "Heutige Termine",
      value: String(kpis.today_appointments_count),
      note: kpis.today_appointments_count ? `${kpis.today_appointments_open_count} noch offen` : "frei oder geschlossen",
      tone: "quiet",
      href: "/termine",
    },
  ];

  return (
    <div className="figures rounded-xl">
      {figures.map((figure) => (
        <Link key={figure.label} href={figure.href}>
          <span className="figures-label">{figure.label}</span>
          <b>{figure.value}</b>
          <small data-tone={figure.tone}>{figure.note}</small>
        </Link>
      ))}
    </div>
  );
}

function RevenuePanel({ chart, busy }: { chart: DashboardSeries; busy: boolean }) {
  const slots = chart.revenue.map((row) => slot(chart.bucket, row.start, row.end));
  const total = chart.revenue.reduce((sum, row) => sum + row.cents, 0);
  const before = chart.revenue.reduce((sum, row) => sum + row.previous_cents, 0);
  const diff = before ? Math.round(((total - before) / before) * 100) : null;
  let note = "Zahlungen im Zeitraum";
  // Against a period with almost nothing in it a percentage says nothing.
  if (diff !== null) note = diff > 200 ? `Im Zeitraum davor ${euro(before)}` : `${Math.abs(diff)} % ${diff >= 0 ? "mehr" : "weniger"} als im Zeitraum davor (${euro(before)})`;

  return (
    <Panel
      title={`${euro(total)} eingegangen`}
      note={note}
      table={{
        head: ["Zeitraum", "Eingang", "Zeitraum davor"],
        rows: chart.revenue.map((row, i) => [slots[i].long, formatEuro(row.cents), formatEuro(row.previous_cents)]),
      }}
    >
      <Trend
        label="Zahlungseingang im Verlauf"
        x={slots.map((entry) => entry.short)}
        xLong={slots.map((entry) => entry.long)}
        kind={chart.bucket === "day" ? "bar" : "area"}
        height={290}
        format={formatEuro}
        axisFormat={axisEuro}
        busy={busy}
        series={[
          { key: "now", label: "Dieser Zeitraum", color: "var(--viz-1)", values: chart.revenue.map((row) => row.cents) },
          ...(chart.bucket === "day"
            ? []
            : [{ key: "before", label: "Zeitraum davor", color: "var(--viz-2)", values: chart.revenue.map((row) => row.previous_cents) }]),
        ]}
      />
    </Panel>
  );
}

function AgeingPanel() {
  const { data, isError, refetch } = useReceivablesAging();
  const router = useRouter();
  if (!data) return isError ? <LoadError onRetry={() => void refetch()}>Die offenen Rechnungen ließen sich nicht laden.</LoadError> : <PlateGhost height={400} />;

  return (
    <Panel
      title={`${euro(data.total_open_cents)} stehen offen`}
      note="Nach Fälligkeit. Ein Klick zeigt die Rechnungen dazu."
      table={{ head: ["Fälligkeit", "Rechnungen", "Offen"], rows: AGING_BUCKETS.map((key) => [AGING[key].label, data.buckets[key].count, formatEuro(data.buckets[key].open_cents)]) }}
    >
      <Split
        label="Offene Rechnungen nach Alter"
        format={euro}
        onPick={(key) => router.push(`/zahlungen?alter=${key}`)}
        parts={AGING_BUCKETS.map((key) => ({ key, label: AGING[key].label, value: data.buckets[key].open_cents, color: AGING[key].color }))}
      />
      <Link href="/zahlungen" className="mt-auto inline-flex min-h-11 items-center self-start pt-3 font-bold underline underline-offset-4">
        Alle offenen Rechnungen
      </Link>
    </Panel>
  );
}

function MethodsPanel({ chart }: { chart: DashboardSeries }) {
  const total = chart.by_method.reduce((sum, row) => sum + row.cents, 0);

  return (
    <Panel
      title="Wie bezahlt wird"
      note={`${plural(chart.by_method.reduce((sum, row) => sum + row.count, 0), "Zahlung", "Zahlungen")} im Zeitraum`}
      table={{ head: ["Zahlungsart", "Anzahl", "Summe"], rows: chart.by_method.map((row) => [paymentMethodLabels[row.method as PaymentMethod] ?? row.method, row.count, formatEuro(row.cents)]) }}
    >
      {total ? (
        <Split
          label="Zahlungsarten"
          format={euro}
          parts={chart.by_method.map((row) => ({
            key: row.method,
            label: paymentMethodLabels[row.method as PaymentMethod] ?? row.method,
            value: row.cents,
            color: METHOD_COLORS[row.method] ?? "var(--viz-6)",
          }))}
        />
      ) : (
        <EmptyBay>In diesem Zeitraum ging keine Zahlung ein.</EmptyBay>
      )}
    </Panel>
  );
}

function FlowPanel({ chart, busy, onDay }: { chart: DashboardSeries; busy: boolean; onDay: (day: string) => void }) {
  const slots = chart.orders.map((row) => slot(chart.bucket, row.start, row.end));
  const received = chart.orders.reduce((sum, row) => sum + row.received, 0);
  const completed = chart.orders.reduce((sum, row) => sum + row.completed, 0);

  return (
    <Panel
      title="Aufträge rein und raus"
      note={`${received} angenommen, ${completed} abgeschlossen.${chart.bucket === "day" ? " Ein Klick zeigt den Tag in der Halle." : ""}`}
      table={{ head: ["Zeitraum", "Angenommen", "Abgeschlossen"], rows: chart.orders.map((row, i) => [slots[i].long, row.received, row.completed]) }}
    >
      <Trend
        label="Angenommene und abgeschlossene Aufträge im Verlauf"
        x={slots.map((entry) => entry.short)}
        xLong={slots.map((entry) => entry.long)}
        kind="line"
        height={330}
        ticks={countTicks}
        format={(value) => value.toLocaleString("de-DE")}
        busy={busy}
        onPick={chart.bucket === "day" ? (i) => onDay(chart.orders[i].start) : undefined}
        series={[
          { key: "in", label: "Angenommen", color: "var(--viz-1)", values: chart.orders.map((row) => row.received) },
          { key: "out", label: "Abgeschlossen", color: "var(--viz-4)", values: chart.orders.map((row) => row.completed) },
        ]}
      />
    </Panel>
  );
}

function LiftsPanel({ chart }: { chart: DashboardSeries }) {
  const [bay, setBay] = useUrlState<string>("buehne", "");
  const hours = (minutes: number) => `${Math.round(minutes / 60).toLocaleString("de-DE")} Std.`;

  return (
    <Panel
      title="Wie voll die Bühnen sind"
      note="Gebuchte Zeit an Arbeitstagen. Ein Klick hebt die Bühne oben hervor."
      table={{
        head: ["Bühne", "Einsätze", "Gebucht", "Auslastung"],
        rows: chart.lifts.map((lift) => [lift.name, lift.visits, hours(lift.booked_minutes), `${lift.percent} %`]),
      }}
    >
      {chart.lifts.length ? (
        <RankBars
          format={(value) => `${value} %`}
          max={100}
          picked={bay || null}
          onPick={(key) => setBay(key === bay ? "" : key)}
          parts={chart.lifts.map((lift) => ({
            key: lift.resource_id,
            label: lift.name,
            note: `${plural(lift.visits, "Auto", "Autos")}, ${hours(lift.booked_minutes)}`,
            value: lift.percent,
            color: "var(--viz-1)",
          }))}
        />
      ) : (
        <EmptyBay>Noch keine Bühne angelegt.</EmptyBay>
      )}
    </Panel>
  );
}

function ServicesPanel({ chart }: { chart: DashboardSeries }) {
  return (
    <Panel
      title="Was gemacht wird"
      note="Termine nach Arbeit"
      table={{ head: ["Arbeit", "Termine", "Stunden"], rows: chart.services.map((row) => [serviceLabel(row.service_type), row.count, Math.round(row.minutes / 60)]) }}
    >
      {chart.services.length ? (
        <RankBars
          format={(value) => value.toLocaleString("de-DE")}
          parts={chart.services.slice(0, 7).map((row) => ({ key: row.service_type, label: serviceLabel(row.service_type), value: row.count, color: "var(--viz-2)" }))}
        />
      ) : (
        <EmptyBay>In diesem Zeitraum gab es keine Termine.</EmptyBay>
      )}
    </Panel>
  );
}

function ApprovalsPanel({ chart }: { chart: DashboardSeries }) {
  const now = useNow(60_000);
  const rows = chart.approvals.slice(0, 6);

  return (
    <section className="vz-panel">
      <header>
        <div>
          <h2>Warten auf den Kunden</h2>
          <p>Die ältesten Kostenvoranschläge zuerst</p>
        </div>
        {rows.length ? (
          <Link href="/auftraege?freigabe=offen" className="shrink-0 font-bold underline underline-offset-4">
            Alle ansehen
          </Link>
        ) : null}
      </header>
      {rows.length ? (
        <ul className="-mx-3">
          {rows.map((row) => (
            <li key={row.id}>
              <Link href={`/auftraege/${row.id}`} className="grid grid-cols-[64px_minmax(0,1fr)_auto] items-center gap-3 rounded-lg px-3 py-2 hover:bg-brand-50 sm:grid-cols-[72px_minmax(0,1fr)_auto] sm:gap-4">
                <ParkedCar car={carFrom(row.vehicle_model, row.vehicle_color, row.vehicle_plate)} plate={row.vehicle_plate} />
                <span className="min-w-0">
                  <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <LicensePlate size="sm">{row.vehicle_plate}</LicensePlate>
                    <b className="leading-snug sm:truncate">{row.customer_name ?? "Ohne Kunde"}</b>
                  </span>
                  <span className="mt-1 block text-sm text-slate-600 sm:truncate">
                    {row.vehicle_model}, {plural(row.positions, "Position", "Positionen")}
                  </span>
                </span>
                <span className="text-right">
                  <b className="block tabular-nums">{euro(row.gross_cents)}</b>
                  <span className="block text-sm text-slate-600">{since(row.waiting_since, now)}</span>
                </span>
              </Link>
            </li>
          ))}
        </ul>
      ) : (
        <EmptyBay>Kein Kostenvoranschlag offen. Alle Kunden haben geantwortet.</EmptyBay>
      )}
    </section>
  );
}

function VisitRow({ href, time, title, plate }: { href: string; time: string; title: string | null; plate?: string | null }) {
  return (
    <li>
      <Link href={href} className="-mx-3 flex min-h-11 items-center gap-4 rounded-lg px-3 py-2 hover:bg-brand-50">
        <span className="w-12 shrink-0 font-bold tabular-nums">{time}</span>
        <span className="min-w-0 flex-1 sm:truncate">{title}</span>
        <LicensePlate size="sm">{plate}</LicensePlate>
      </Link>
    </li>
  );
}

function TodayPanel({ data, hall }: { data: DashboardData; hall: ReturnType<typeof useHall>["jobs"] }) {
  const { appointments, ready_for_pickup: ready } = data.today;
  const now = useNow(60_000);
  const current = now ? localTime(now) : null;
  // On closed days the list looks ahead to the next working day.
  const coming =
    current && !appointments.length
      ? hall.filter((job) => job.day > current.day).sort((a, b) => a.day.localeCompare(b.day) || a.start - b.start)
      : [];
  const next = coming.filter((job) => job.day === coming[0]?.day).slice(0, 5);

  return (
    <section className="vz-panel">
      <header>
        <div>
          <h2>Heute</h2>
          <p>{appointments.length ? plural(appointments.length, "Termin", "Termine") : "Keine Termine im Kalender"}</p>
        </div>
      </header>
      {appointments.length ? (
        <ul className="divide-y divide-slate-200">
          {appointments.slice(0, 6).map((appointment) => (
            <VisitRow
              key={appointment.id}
              href="/termine"
              time={appointment.starts_at ? clock(localTime(appointment.starts_at).minute) : ""}
              title={appointment.title}
              plate={appointment.vehicle_plate}
            />
          ))}
        </ul>
      ) : next.length ? (
        <>
          <h3 className="font-extrabold">Weiter geht es am {dayLabel(next[0].day)}</h3>
          <ul className="divide-y divide-slate-200">
            {next.map((job) => (
              <VisitRow
                key={job.id}
                href={job.orderId ? `/auftraege/${job.orderId}` : `/termine?tag=${job.day}`}
                time={clock(job.start)}
                title={job.title}
                plate={job.plate}
              />
            ))}
          </ul>
        </>
      ) : null}
      <h3 className={cn("font-extrabold", (appointments.length > 0 || next.length > 0) && "mt-5")}>Abholbereit</h3>
      {ready.length ? (
        <ul className="-mx-3 mt-1">
          {ready.slice(0, 5).map((order) => (
            <li key={order.id}>
              <Link href={`/auftraege/${order.id}`} className="grid grid-cols-[64px_minmax(0,1fr)_auto] items-center gap-4 rounded-lg px-3 py-1.5 hover:bg-brand-50">
                <ParkedCar car={carFrom(order.vehicle_model, order.vehicle_color, order.vehicle_plate)} plate={order.vehicle_plate} />
                <span className="min-w-0">
                  <b className="block leading-snug sm:truncate">{order.customer_name}</b>
                  <span className="block truncate text-sm text-slate-600">{order.vehicle_model}</span>
                </span>
                <LicensePlate size="sm">{order.vehicle_plate}</LicensePlate>
              </Link>
            </li>
          ))}
        </ul>
      ) : (
        <p className="mt-1 text-slate-600">Kein Auto wartet auf seinen Besitzer.</p>
      )}
    </section>
  );
}

function AutomationPanel({ data }: { data: DashboardData }) {
  const { automation } = data;

  return (
    <section className="vz-panel">
      <header>
        <div>
          <h2>Automatisierung</h2>
          <p>Erinnerungen, die ohne Zutun an Kunden gehen</p>
        </div>
        <Link href="/automationen/protokoll" className="shrink-0 font-bold underline underline-offset-4">
          Protokoll
        </Link>
      </header>
      <dl className="grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-3">
        {[
          ["Aufträge daraus, dieser Monat", euro(automation.attributed_revenue_mtd_cents)],
          ["Aufträge daraus, insgesamt", euro(automation.attributed_revenue_cents)],
          ["Nachrichten geplant", automation.next_sends_count.toLocaleString("de-DE")],
        ].map(([label, value]) => (
          <div key={label} className="flex flex-col-reverse justify-end">
            <dt className="mt-1 text-sm text-slate-600">{label}</dt>
            <dd className="text-[1.75rem] font-extrabold leading-none tracking-tight tabular-nums">{value}</dd>
          </div>
        ))}
      </dl>
      {automation.next_sends.length ? (
        <ul className="mt-5 divide-y divide-slate-200">
          {automation.next_sends.slice(0, 4).map((send) => {
            const at = send.planned_at ? localTime(send.planned_at) : null;

            return (
              <li key={send.id} className="flex justify-between gap-4 py-2.5">
                <span className="min-w-0 truncate">{send.recipe_name ?? "Nachricht"}</span>
                <span className="shrink-0 tabular-nums text-slate-600">{at ? `${dayLabel(at.day, "short")}, ${clock(at.minute)}` : "ohne Termin"}</span>
              </li>
            );
          })}
        </ul>
      ) : (
        <p className="mt-5 text-slate-600">
          Gerade ist keine Nachricht vorgemerkt.{" "}
          <Link href="/automationen" className="font-bold text-slate-900 underline underline-offset-4">
            Regeln ansehen
          </Link>
        </p>
      )}
    </section>
  );
}
