"use client";

import Link from "next/link";
import { useEffect } from "react";
import { Live, Panel, RankBars, Trend, countTicks, useUrlState } from "@werkstattos/ui";
import { PlatformYard } from "@/components/platform-yard";
import { ErrorState, KpiSkeleton } from "@/components/states";
import { formatCents, formatNumber, formatShortDate } from "@/lib/format";
import type { Overview, PageMeta, WorkshopSummary } from "@/lib/types";
import { useApi } from "@/lib/use-api";

const REFRESH_MS = 60_000;

const ago = (seconds: number) =>
  seconds < 15 ? "gerade aktualisiert" : seconds < 90 ? `vor ${seconds} Sekunden aktualisiert` : `vor ${Math.round(seconds / 60)} Minuten aktualisiert`;

export default function OverviewPage() {
  const overview = useApi<Overview>("/admin/overview");
  const workshops = useApi<WorkshopSummary[], PageMeta>("/admin/workshops?per_page=100");
  const [plan, setPlan] = useUrlState<string>("tarif", "");
  const { data, error, loading, reload } = overview;
  const reloadWorkshops = workshops.reload;

  useEffect(() => {
    const timer = window.setInterval(() => {
      if (document.hidden) return;
      reload();
      reloadWorkshops();
    }, REFRESH_MS);

    return () => window.clearInterval(timer);
  }, [reload, reloadWorkshops]);

  const signups = data?.signups_per_week ?? [];
  const joined = signups.reduce((sum, point) => sum + point.count, 0);
  const pickedPlan = data?.plan_distribution.find((item) => (item.plan_key ?? "none") === plan);

  return (
    <>
      <div className="yard-head">
        <h1>Der Hof der Plattform</h1>
        <Live
          updatedAt={data ? Date.parse(data.generated_at) : 0}
          busy={loading}
          onRefresh={() => {
            reload();
            reloadWorkshops();
          }}
          ago={ago}
          refresh="Zahlen neu laden"
        />
        {pickedPlan ? (
          <button type="button" className="yard-filter" onClick={() => setPlan("")}>
            Nur Tarif {pickedPlan.plan_name}, Filter lösen
          </button>
        ) : null}
      </div>

      <PlatformYard list={workshops} plan={plan} />

      <div className="shell-main mx-auto max-w-[1480px] space-y-4">
        {error && !data ? <ErrorState error={error} onRetry={reload} /> : null}
        {loading && !data ? <KpiSkeleton /> : null}

        {data ? (
          <>
            <div className="figures rounded-xl">
              {[
                {
                  label: "Werkstätten",
                  value: formatNumber(data.workshops.total),
                  note: `${formatNumber(data.workshops.active)} aktiv, ${formatNumber(data.workshops.trialing)} in der Testphase`,
                  href: "/werkstaetten",
                },
                {
                  label: "Angemeldet in 30 Tagen",
                  value: formatNumber(data.users.active),
                  note: `von ${formatNumber(data.users.total)} Benutzern, ${formatNumber(data.users.locked)} gesperrt`,
                  href: "/benutzer",
                },
                {
                  label: "Neue Aufträge",
                  value: formatNumber(data.work_orders_30d),
                  note: "in 30 Tagen, alle Werkstätten",
                  href: "/werkstaetten",
                },
                {
                  label: "Rechnungen brutto",
                  value: formatCents(data.billed_revenue_30d_cents, { compact: true }),
                  note: "in 30 Tagen, abzüglich Gutschriften",
                  href: "/werkstaetten",
                },
              ].map((figure) => (
                <Link key={figure.label} href={figure.href}>
                  <span className="figures-label">{figure.label}</span>
                  <b>{figure.value}</b>
                  <small>{figure.note}</small>
                </Link>
              ))}
            </div>

            <div className="grid grid-cols-1 gap-4 lg:grid-cols-[1.7fr_1fr]">
              <Panel
                title={`${formatNumber(joined)} neue ${joined === 1 ? "Werkstatt" : "Werkstätten"} in 12 Wochen`}
                note="Anmeldungen je Woche"
                table={{
                  head: ["Woche ab", "Anmeldungen"],
                  rows: signups.map((point) => [formatShortDate(point.week_start), point.count]),
                }}
              >
                <Trend
                  label="Neue Werkstätten pro Woche"
                  kind="bar"
                  height={250}
                  x={signups.map((point) => formatShortDate(point.week_start))}
                  xLong={signups.map((point) => `Woche ab ${formatShortDate(point.week_start)}`)}
                  series={[{ key: "count", label: "Anmeldungen", color: "var(--viz-1)", values: signups.map((point) => point.count) }]}
                  format={formatNumber}
                  ticks={countTicks}
                />
              </Panel>

              <Panel
                title="Tarife"
                note="Ein Klick zeigt die Hallen mit diesem Tarif."
                table={{ head: ["Tarif", "Werkstätten"], rows: data.plan_distribution.map((item) => [item.plan_name, item.count]) }}
              >
                {data.plan_distribution.length ? (
                  <RankBars
                    parts={data.plan_distribution.map((item) => ({
                      key: item.plan_key ?? "none",
                      label: item.plan_name,
                      value: item.count,
                      color: "var(--viz-2)",
                    }))}
                    format={formatNumber}
                    picked={plan || null}
                    onPick={(key) => setPlan(key === plan ? "" : key)}
                  />
                ) : (
                  <p className="text-slate-600">Noch keine Tarife angelegt.</p>
                )}
                <Link href="/tarife" className="mt-6 inline-block font-bold text-slate-900 underline underline-offset-4 hover:text-brand-700">
                  Tarife bearbeiten
                </Link>
              </Panel>
            </div>
          </>
        ) : null}
      </div>
    </>
  );
}
