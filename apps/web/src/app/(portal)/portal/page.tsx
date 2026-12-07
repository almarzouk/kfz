"use client";

import Link from "next/link";
import { Button } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { useLogoutPortal, usePortalDashboard, usePortalSession } from "@/lib/portal/hooks";

export default function PortalDashboardPage() {
  const { data: session, isLoading: sessionLoading } = usePortalSession();
  const { data: dashboard, isLoading: dashboardLoading } = usePortalDashboard();
  const logout = useLogoutPortal();

  if (sessionLoading) {
    return (
      <PortalShell>
        <p className="px-4 py-10 text-sm text-slate-500">Portal wird geladen…</p>
      </PortalShell>
    );
  }

  if (!session?.authenticated) {
    return (
      <PortalShell>
        <div className="mx-auto max-w-md px-4 py-10 text-center">
          <p className="text-sm text-slate-600">Bitte melden Sie sich an.</p>
          <Link href="/portal/login" className="mt-4 inline-block text-brand-700 hover:underline">
            Zum Login
          </Link>
        </div>
      </PortalShell>
    );
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="mx-auto max-w-3xl space-y-6 px-4 py-8">
        <div className="rounded-2xl border border-slate-200 bg-white p-6">
          <h1 className="text-xl font-semibold text-slate-900">
            Willkommen{dashboard?.customer_name ? `, ${dashboard.customer_name}` : ""}
          </h1>
          <p className="mt-2 text-sm text-slate-600">{session.account?.email}</p>

          {dashboardLoading || !dashboard ? (
            <p className="mt-4 text-sm text-slate-500">Dashboard wird geladen…</p>
          ) : (
            <dl className="mt-6 grid gap-4 sm:grid-cols-2">
              <div className="rounded-xl border border-slate-200 p-4">
                <dt className="text-sm text-slate-500">Fahrzeuge</dt>
                <dd className="text-2xl font-semibold text-slate-900">{dashboard.vehicles_count}</dd>
              </div>
              <div className="rounded-xl border border-slate-200 p-4">
                <dt className="text-sm text-slate-500">Offene Rechnungen</dt>
                <dd className="text-2xl font-semibold text-slate-900">{dashboard.open_invoices_count}</dd>
              </div>
            </dl>
          )}

          <div className="mt-6 flex flex-wrap gap-3">
            <Link href="/portal/fahrzeuge" className="text-sm font-medium text-brand-700 hover:underline">
              Fahrzeuge ansehen
            </Link>
            <Link href="/portal/rechnungen" className="text-sm font-medium text-brand-700 hover:underline">
              Rechnungen ansehen
            </Link>
          </div>

          <Button
            variant="secondary"
            className="mt-6"
            disabled={logout.isPending}
            onClick={() => void logout.mutateAsync()}
          >
            Abmelden
          </Button>
        </div>
      </div>
    </PortalShell>
  );
}
