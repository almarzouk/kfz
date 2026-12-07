"use client";

import Link from "next/link";
import { ArrowRight, Building2, ClipboardList, Euro, Users } from "lucide-react";
import { Card, CardContent, CardDescription, CardHeader, CardTitle, PageHeader, StatCard } from "@werkstattos/ui";
import { ErrorState, KpiSkeleton } from "@/components/states";
import { SignupsChart } from "@/components/signups-chart";
import { formatCents, formatDateTime, formatNumber } from "@/lib/format";
import type { Overview } from "@/lib/types";
import { useApi } from "@/lib/use-api";

export default function OverviewPage() {
  const { data, error, loading, reload } = useApi<Overview>("/admin/overview");

  return (
    <div className="space-y-6">
      <PageHeader
        title="Übersicht"
        description={
          data ? `Plattform-Kennzahlen · Stand ${formatDateTime(data.generated_at)}` : "Plattform-Kennzahlen"
        }
      />

      {error && !data ? <ErrorState error={error} onRetry={reload} /> : null}
      {loading && !data ? <KpiSkeleton /> : null}

      {data ? (
        <>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
              label="Werkstätten"
              value={formatNumber(data.workshops.total)}
              subtitle={`${formatNumber(data.workshops.active)} aktiv · ${formatNumber(data.workshops.trialing)} in Testphase · ${formatNumber(data.workshops.suspended)} gesperrt`}
              icon={<Building2 className="h-5 w-5" aria-hidden />}
            />
            <StatCard
              label="Aktive Nutzer (30 Tage)"
              value={formatNumber(data.users.active)}
              subtitle={`von ${formatNumber(data.users.total)} Nutzern · ${formatNumber(data.users.locked)} gesperrt`}
              icon={<Users className="h-5 w-5" aria-hidden />}
              tone="sky"
            />
            <StatCard
              label="Neue Aufträge (30 Tage)"
              value={formatNumber(data.work_orders_30d)}
              subtitle="über alle Werkstätten"
              icon={<ClipboardList className="h-5 w-5" aria-hidden />}
              tone="amber"
            />
            <StatCard
              label="Fakturierter Umsatz (30 Tage)"
              value={formatCents(data.billed_revenue_30d_cents, { compact: true })}
              subtitle="brutto, Rechnungen abzgl. Gutschriften"
              icon={<Euro className="h-5 w-5" aria-hidden />}
              tone="emerald"
            />
          </div>

          <div className="grid gap-4 lg:grid-cols-3">
            <Card className="lg:col-span-2">
              <CardHeader>
                <CardTitle>Neue Werkstätten pro Woche</CardTitle>
                <CardDescription>
                  Letzte 12 Wochen · {formatNumber(data.signups_per_week.reduce((sum, point) => sum + point.count, 0))}{" "}
                  Anmeldungen
                </CardDescription>
              </CardHeader>
              <CardContent>
                <SignupsChart data={data.signups_per_week} />
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle>Tarifverteilung</CardTitle>
                <CardDescription>Werkstätten je Tarif</CardDescription>
              </CardHeader>
              <CardContent>
                <PlanDistribution items={data.plan_distribution} total={data.workshops.total} />
                <Link
                  href="/tarife"
                  className="mt-5 inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:text-brand-800"
                >
                  Tarife & Abos ansehen
                  <ArrowRight className="h-4 w-4" aria-hidden />
                </Link>
              </CardContent>
            </Card>
          </div>

          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatusTile label="Aktiv" value={data.workshops.active} href="/werkstaetten?status=active" />
            <StatusTile label="Testphase" value={data.workshops.trialing} href="/werkstaetten?status=trialing" />
            <StatusTile label="Zahlung überfällig" value={data.workshops.past_due} href="/werkstaetten?status=past_due" />
            <StatusTile label="Gesperrt" value={data.workshops.suspended} href="/werkstaetten?status=suspended" />
          </div>
        </>
      ) : null}
    </div>
  );
}

function PlanDistribution({ items, total }: { items: Overview["plan_distribution"]; total: number }) {
  if (items.length === 0) {
    return <p className="text-sm text-slate-500">Noch keine Tarife angelegt.</p>;
  }

  return (
    <ul className="space-y-4">
      {items.map((item) => {
        const share = total > 0 ? (item.count / total) * 100 : 0;

        return (
          <li key={item.plan_key ?? "none"}>
            <div className="mb-1.5 flex items-baseline justify-between text-sm">
              <span className="font-medium text-slate-700">{item.plan_name}</span>
              <span className="tabular-nums text-slate-500">
                {formatNumber(item.count)}
                <span className="ml-1.5 text-xs text-slate-400">
                  ({new Intl.NumberFormat("de-DE", { maximumFractionDigits: 0 }).format(share)} %)
                </span>
              </span>
            </div>
            <div className="h-2 overflow-hidden rounded-full bg-slate-100">
              <div className="h-full rounded-full bg-brand-500" style={{ width: `${share}%` }} />
            </div>
          </li>
        );
      })}
    </ul>
  );
}

function StatusTile({ label, value, href }: { label: string; value: number; href: string }) {
  return (
    <Link
      href={href}
      className="group flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 transition-colors hover:border-slate-300"
    >
      <span className="text-sm text-slate-600">{label}</span>
      <span className="flex items-center gap-2">
        <span className="text-lg font-semibold tabular-nums text-slate-900">{formatNumber(value)}</span>
        <ArrowRight className="h-4 w-4 text-slate-300 transition-colors group-hover:text-slate-500" aria-hidden />
      </span>
    </Link>
  );
}
