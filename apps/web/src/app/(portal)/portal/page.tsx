"use client";

import Link from "next/link";
import { useMemo } from "react";
import { Button, Live, Panel, RankBars, Skeleton, Trend } from "@werkstattos/ui";
import { MyCar } from "@/components/portal/my-car";
import { PortalShell } from "@/components/portal/portal-shell";
import { localTime } from "@/lib/hall/time";
import { formatEuro, type PortalInvoice } from "@/lib/portal/api";
import { useLogoutPortal, usePortalDashboard, usePortalInvoices, usePortalSession, usePortalVisits } from "@/lib/portal/hooks";
import { isOpenInvoice, portalDate } from "@/lib/portal/status";

const gross = (invoice: PortalInvoice) => (invoice.type === "credit_note" ? -1 : 1) * (invoice.totals?.gross_cents ?? 0);

const euro = (cents: number) =>
  new Intl.NumberFormat("de-DE", { style: "currency", currency: "EUR", maximumFractionDigits: 0 }).format(cents / 100);

const ago = (seconds: number) =>
  seconds < 15 ? "gerade aktualisiert" : seconds < 90 ? `vor ${seconds} Sekunden aktualisiert` : `vor ${Math.round(seconds / 60)} Minuten aktualisiert`;

/** The last eight quarters, oldest first. */
function quarters(now: Date) {
  return Array.from({ length: 8 }, (_, i) => {
    const index = now.getFullYear() * 4 + Math.floor(now.getMonth() / 3) - 7 + i;

    return { key: index, short: `Q${(index % 4) + 1} ${String(Math.floor(index / 4)).slice(2)}`, long: `${(index % 4) + 1}. Quartal ${Math.floor(index / 4)}` };
  });
}

const quarterOf = (date: string) => Number(date.slice(0, 4)) * 4 + Math.floor((Number(date.slice(5, 7)) - 1) / 3);

function Costs({ invoices }: { invoices: PortalInvoice[] }) {
  const bills = useMemo(
    () => invoices.filter((invoice) => ["invoice", "credit_note"].includes(invoice.type) && invoice.status !== "cancelled" && invoice.issue_date),
    [invoices],
  );
  const span = useMemo(() => quarters(new Date()), []);
  const values = span.map((quarter) =>
    bills.filter((invoice) => quarterOf(invoice.issue_date ?? "") === quarter.key).reduce((sum, invoice) => sum + gross(invoice), 0),
  );
  const cars = [...new Set(bills.map((invoice) => invoice.vehicle?.plate ?? "Ohne Fahrzeug"))]
    .map((plate) => {
      const own = bills.filter((invoice) => (invoice.vehicle?.plate ?? "Ohne Fahrzeug") === plate);

      return { key: plate, label: plate, value: own.reduce((sum, invoice) => sum + gross(invoice), 0), note: `${own.length} ${own.length === 1 ? "Beleg" : "Belege"}`, color: "var(--viz-2)" };
    })
    .sort((a, b) => b.value - a.value);

  if (bills.length === 0) return null;

  return (
    <div className="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[1.6fr_1fr]">
      <Panel
        title={`${euro(values.reduce((sum, value) => sum + value, 0))} in zwei Jahren`}
        note="Rechnungen je Quartal, Gutschriften abgezogen"
        table={{ head: ["Quartal", "Betrag"], rows: span.map((quarter, i) => [quarter.long, formatEuro(values[i])]) }}
      >
        <Trend
          label="Rechnungen je Quartal"
          kind="bar"
          height={230}
          x={span.map((quarter) => quarter.short)}
          xLong={span.map((quarter) => quarter.long)}
          series={[{ key: "gross", label: "Rechnungen", color: "var(--viz-2)", values }]}
          format={formatEuro}
          axisFormat={euro}
        />
      </Panel>
      <Panel title="Nach Fahrzeug" note="Alle Belege im Portal" table={{ head: ["Fahrzeug", "Betrag"], rows: cars.map((car) => [car.label, formatEuro(car.value)]) }}>
        <RankBars parts={cars} format={euro} />
      </Panel>
    </div>
  );
}

export default function PortalDashboardPage() {
  const { data: session, isLoading: sessionLoading } = usePortalSession();
  const { data: dashboard } = usePortalDashboard();
  const visits = usePortalVisits();
  const { data: invoices } = usePortalInvoices();
  const logout = useLogoutPortal();

  if (sessionLoading) {
    return (
      <PortalShell>
        <p className="portal-main font-semibold text-slate-600">Portal wird geladen…</p>
      </PortalShell>
    );
  }

  if (!session?.authenticated) {
    return (
      <PortalShell>
        <div className="portal-main">
          <h1>Bitte melden Sie sich an</h1>
          <p className="mt-3 text-slate-700">Sie bekommen den Zugang als Link per E-Mail, ohne Passwort.</p>
          <Link href="/portal/login" className="mycar-book mt-6">
            Zum Login
          </Link>
        </div>
      </PortalShell>
    );
  }

  const open = (invoices ?? []).filter(isOpenInvoice);
  const due = open.map((invoice) => invoice.due_date).filter(Boolean).sort()[0];
  const late = Boolean(due && due.slice(0, 10) < localTime(new Date()).day);

  return (
    <PortalShell branding={session.branding}>
      <div className="portal-main">
        <div className="portal-head">
          <h1>Guten Tag{dashboard?.customer_name ? `, ${dashboard.customer_name}` : ""}</h1>
          <Live updatedAt={visits.dataUpdatedAt} busy={visits.isFetching} onRefresh={() => void visits.refetch()} ago={ago} refresh="Stand neu laden" />
        </div>

        {visits.isError ? (
          <p role="alert" className="mycar-none">Der Stand Ihres Autos lässt sich gerade nicht laden. Bitte gleich noch einmal versuchen.</p>
        ) : visits.data ? (
          <MyCar visits={visits.data} />
        ) : (
          <Skeleton className="h-[460px] w-full rounded-xl" />
        )}

        <div className="figures mt-4 rounded-xl">
          <Link href="/portal/rechnungen">
            <span className="figures-label">Offene Rechnungen</span>
            <b>{dashboard?.open_invoices_count ?? "–"}</b>
            <small data-tone={late ? "bad" : undefined}>{due ? `${late ? "überfällig seit" : "nächste fällig am"} ${portalDate(due)}` : open.length ? "ohne Fälligkeit" : "alles bezahlt"}</small>
          </Link>
          <Link href="/portal/rechnungen">
            <span className="figures-label">Offener Betrag</span>
            <b>{euro(open.reduce((sum, invoice) => sum + gross(invoice), 0))}</b>
            <small>Rechnungssumme brutto</small>
          </Link>
          <Link href="/portal/fahrzeuge">
            <span className="figures-label">Fahrzeuge</span>
            <b>{dashboard?.vehicles_count ?? "–"}</b>
            <small>mit ganzem Verlauf</small>
          </Link>
          <Link href="/portal/abos">
            <span className="figures-label">Abos</span>
            <b>Ansehen</b>
            <small>Wartung und Einlagerung</small>
          </Link>
        </div>

        <Costs invoices={invoices ?? []} />

        <p className="mt-8 flex flex-wrap items-center gap-4 text-sm text-slate-700">
          Angemeldet als {session.account?.email}
          <Button variant="outline" size="sm" disabled={logout.isPending} onClick={() => void logout.mutateAsync()}>
            Abmelden
          </Button>
        </p>
      </div>
    </PortalShell>
  );
}
