"use client";

import { useSearchParams } from "next/navigation";
import { Button } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { DemoBillingSettings } from "@/components/demo/demo-billing-settings";
import { useMe } from "@/lib/auth/hooks";
import { branding } from "@/lib/branding";
import { useBillingPortal, useCheckout, usePlatformBillingSummary } from "@/lib/platform-billing/hooks";

const billingStatusLabels: Record<string, string> = {
  trialing: "Testphase",
  active: "Aktiv",
  past_due: "Zahlung überfällig",
  suspended: "Gesperrt",
  cancelled: "Gekündigt",
};

function formatEuro(cents: number): string {
  return new Intl.NumberFormat("de-DE", {
    style: "currency",
    currency: "EUR",
  }).format(cents / 100);
}

function UsageBar({
  label,
  usage,
  limit,
  status,
}: {
  label: string;
  usage: number;
  limit: number | null;
  status: string;
}) {
  const percent = limit && limit > 0 ? Math.min(100, Math.round((usage / limit) * 100)) : 0;

  return (
    <div className="space-y-1">
      <div className="flex justify-between text-sm">
        <span className="font-medium text-slate-700">{label}</span>
        <span className="text-slate-600">
          {usage}
          {limit !== null ? ` / ${limit}` : ""}
        </span>
      </div>
      {limit !== null ? (
        <div className="h-2 overflow-hidden rounded-full bg-slate-100">
          <div
            className={`h-full rounded-full ${
              status === "blocked"
                ? "bg-red-500"
                : status === "warn"
                  ? "bg-amber-500"
                  : "bg-brand-600"
            }`}
            style={{ width: `${percent}%` }}
          />
        </div>
      ) : null}
    </div>
  );
}

export default function BillingSettingsPage() {
  const { data: me, isLoading } = useMe();

  if (isLoading) {
    return <p className="text-sm text-slate-600">Abrechnung wird geladen…</p>;
  }

  // The read-only demo login gets a simulated checkout; real tenants keep Stripe.
  if (me?.user.is_demo) {
    return <DemoBillingSettings />;
  }

  return <StripeBillingSettings />;
}

function StripeBillingSettings() {
  const searchParams = useSearchParams();
  const checkoutState = searchParams.get("checkout");
  const { data, isLoading, isError } = usePlatformBillingSummary();
  const checkout = useCheckout();
  const portal = useBillingPortal();

  if (isLoading) {
    return <p className="text-sm text-slate-600">Abrechnung wird geladen…</p>;
  }

  if (isError || !data) {
    return <p className="text-sm text-red-600">Abrechnung konnte nicht geladen werden.</p>;
  }

  return (
    <Can permission="billing_saas.manage" fallback={<p className="text-sm text-slate-600">Keine Berechtigung.</p>}>
      <div className="mx-auto max-w-4xl space-y-6">
        <div>
          <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">Abrechnung</h1>
          <p className="mt-1 text-sm text-slate-600">
            Plan, Nutzung und Zahlungsmittel für {branding.productName} verwalten.
          </p>
        </div>

        {checkoutState === "success" ? (
          <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            Checkout abgeschlossen. Ihr Plan wird in Kürze aktualisiert.
          </div>
        ) : null}

        {checkoutState === "cancelled" ? (
          <div className="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Checkout abgebrochen.
          </div>
        ) : null}

        <section className="app-card space-y-4 p-6">
          <div className="flex flex-wrap items-start justify-between gap-4">
            <div>
              <p className="text-sm text-slate-500">Aktueller Plan</p>
              <p className="text-lg font-extrabold tracking-tight text-slate-900">{data.plan?.name ?? "–"}</p>
              <p className="mt-1 text-sm text-slate-600">
                Status: {billingStatusLabels[data.billing_status] ?? data.billing_status}
                {data.billing_cycle ? ` · ${data.billing_cycle === "yearly" ? "Jährlich" : "Monatlich"}` : ""}
              </p>
              {data.trial_ends_at ? (
                <p className="text-sm text-slate-500">
                  Testphase bis {new Date(data.trial_ends_at).toLocaleDateString("de-DE")}
                </p>
              ) : null}
            </div>
            {data.has_stripe_customer ? (
              <Button variant="secondary" onClick={() => portal.mutate()} disabled={portal.isPending}>
                {portal.isPending ? "Öffne Portal…" : "Zahlungsmittel verwalten"}
              </Button>
            ) : null}
          </div>

          {data.automation_paused ? (
            <div className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
              Automatisierungen sind pausiert, das Sendelimit ist erreicht.
            </div>
          ) : null}

          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <UsageBar
              label="Benutzer"
              usage={data.usage.users.usage}
              limit={data.usage.users.limit}
              status={data.usage.users.status}
            />
            <UsageBar
              label="Automation-Sends (Monat)"
              usage={data.usage.automation_sends.usage}
              limit={data.usage.automation_sends.limit}
              status={data.usage.automation_sends.status}
            />
          </div>
        </section>

        <section className="grid grid-cols-1 gap-4 md:grid-cols-3">
          {data.plans.map((plan) => (
            <div
              key={plan.key}
              className={`app-card flex flex-col p-5 ${plan.is_current ? "ring-2 ring-brand-500" : ""}`}
            >
              <h2 className="text-lg font-extrabold tracking-tight text-slate-900">{plan.name}</h2>
              <p className="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">
                {formatEuro(plan.price_monthly_cents)}
                <span className="text-sm font-normal text-slate-500"> / Monat</span>
              </p>
              <p className="mt-1 text-[13px] text-slate-500">
                Jährlich {formatEuro(plan.price_yearly_cents)} (2 Monate gratis)
              </p>
              <ul className="mt-4 flex-1 space-y-1 text-sm text-slate-600">
                <li>{plan.limits.users ?? "∞"} Benutzer</li>
                <li>{plan.limits.automation_sends ?? "∞"} Automation-Sends</li>
              </ul>
              {plan.is_current ? (
                <p className="mt-4 text-sm font-medium text-brand-700">Aktueller Plan</p>
              ) : (
                <div className="mt-4 space-y-2">
                  <Button
                    className="w-full"
                    disabled={checkout.isPending}
                    onClick={() =>
                      checkout.mutate({ plan_key: plan.key, cycle: "monthly" })
                    }
                  >
                    Monatlich wählen
                  </Button>
                  <Button
                    className="w-full"
                    variant="secondary"
                    disabled={checkout.isPending}
                    onClick={() =>
                      checkout.mutate({ plan_key: plan.key, cycle: "yearly" })
                    }
                  >
                    Jährlich wählen
                  </Button>
                </div>
              )}
            </div>
          ))}
        </section>
      </div>
    </Can>
  );
}
