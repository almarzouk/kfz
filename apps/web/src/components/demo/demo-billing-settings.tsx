"use client";

import { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Check, FlaskConical } from "lucide-react";
import { Badge, Button } from "@werkstattos/ui";
import { DemoCardCheckoutDialog } from "@/components/demo/demo-card-checkout-dialog";
import { branding } from "@/lib/branding";
import { demoKeys, fetchDemoPlans, type DemoPlan } from "@/lib/demo/api";
import { formatEuro, formatLimit } from "@/lib/demo/format";

/** Billing page for the read-only demo login: plans + simulated card checkout. */
export function DemoBillingSettings() {
  const { data, isLoading, isError } = useQuery({
    queryKey: demoKeys.plans,
    queryFn: fetchDemoPlans,
    staleTime: 60_000,
  });
  const [selection, setSelection] = useState<{ plan: DemoPlan; cycle: "monthly" | "yearly" } | null>(null);

  if (isLoading) {
    return <p className="text-sm text-slate-600">Abrechnung wird geladen…</p>;
  }

  if (isError || !data) {
    return <p className="text-sm text-red-600">Abrechnung konnte nicht geladen werden.</p>;
  }

  const currentPlan = data.plans.find((plan) => plan.key === data.current_plan);

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <div>
        <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">Abrechnung</h1>
        <p className="mt-1 text-sm text-slate-600">
          Plan, Nutzung und Zahlungsmittel für {branding.productName} verwalten.
        </p>
      </div>

      <div className="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm text-sky-900">
        <FlaskConical className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
        <p>
          <span className="font-semibold">Demo-Abrechnung.</span> Wählen Sie einen Tarif, um den
          Bestellablauf auszuprobieren. Es wird nichts berechnet und nichts gespeichert.
        </p>
      </div>

      <section className="app-card p-6">
        <p className="text-sm text-slate-500">Aktueller Plan</p>
        <p className="text-lg font-extrabold tracking-tight text-slate-900">{currentPlan?.name ?? "–"}</p>
        <p className="mt-1 text-sm text-slate-600">Status: Aktiv · Beispielwerkstatt</p>
      </section>

      <section className="grid grid-cols-1 gap-4 md:grid-cols-3">
        {data.plans.map((plan) => {
          const isCurrent = plan.key === data.current_plan;

          return (
            <div
              key={plan.key}
              className={`app-card flex flex-col p-5 ${isCurrent ? "ring-2 ring-brand-500" : ""}`}
            >
              <div className="flex items-center justify-between gap-2">
                <h2 className="text-lg font-extrabold tracking-tight text-slate-900">{plan.name}</h2>
                {isCurrent ? <Badge variant="secondary">Aktuell</Badge> : null}
              </div>
              <p className="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">
                {formatEuro(plan.price_monthly_cents)}
                <span className="text-sm font-normal text-slate-500"> / Monat</span>
              </p>
              <p className="mt-1 text-[13px] text-slate-500">
                Jährlich {formatEuro(plan.price_yearly_cents)} (2 Monate gratis)
              </p>
              <ul className="mt-4 flex-1 space-y-1.5 text-sm text-slate-600">
                <li>{formatLimit(plan.limits.users, "Benutzer")}</li>
                <li>{formatLimit(plan.limits.automation_sends, "Automation-Sends")}</li>
                {plan.features.slice(0, 4).map((feature) => (
                  <li key={feature.key} className="flex items-start gap-1.5">
                    <Check className="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden />
                    {feature.label}
                  </li>
                ))}
                {plan.features.length > 4 ? (
                  <li className="text-[13px] text-slate-400">+ {plan.features.length - 4} weitere Funktionen</li>
                ) : null}
              </ul>
              <div className="mt-4 space-y-2">
                <Button className="w-full" onClick={() => setSelection({ plan, cycle: "monthly" })}>
                  Monatlich wählen
                </Button>
                <Button
                  className="w-full"
                  variant="secondary"
                  onClick={() => setSelection({ plan, cycle: "yearly" })}
                >
                  Jährlich wählen
                </Button>
              </div>
            </div>
          );
        })}
      </section>

      {selection ? (
        <DemoCardCheckoutDialog
          plan={selection.plan}
          cycle={selection.cycle}
          onClose={() => setSelection(null)}
        />
      ) : null}
    </div>
  );
}
