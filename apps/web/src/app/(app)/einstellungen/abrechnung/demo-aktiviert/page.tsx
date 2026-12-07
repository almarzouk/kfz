"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { Check, CircleCheckBig, FlaskConical } from "lucide-react";
import { useMe } from "@/lib/auth/hooks";
import { demoKeys, fetchDemoPlans } from "@/lib/demo/api";
import { formatEuro, formatLimit } from "@/lib/demo/format";

export default function DemoPlanActivatedPage() {
  const { data: me, isLoading: meLoading } = useMe();
  const isDemo = Boolean(me?.user.is_demo);
  const searchParams = useSearchParams();
  const planKey = searchParams.get("plan");
  const cycle = searchParams.get("cycle") === "yearly" ? "yearly" : "monthly";

  const { data, isLoading, isError } = useQuery({
    queryKey: demoKeys.plans,
    queryFn: fetchDemoPlans,
    enabled: isDemo,
    staleTime: 60_000,
  });

  if (meLoading || (isDemo && isLoading)) {
    return <p className="text-sm text-slate-600">Wird geladen…</p>;
  }

  const plan = data?.plans.find((candidate) => candidate.key === planKey);

  if (!isDemo || isError || !plan) {
    return (
      <div className="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-700">
        Diese Seite ist nur im Demo-Zugang verfügbar.
        <div className="mt-3">
          <Link href="/einstellungen/abrechnung" className="font-medium text-brand-700 hover:underline">
            Zur Abrechnung →
          </Link>
        </div>
      </div>
    );
  }

  const price = cycle === "yearly" ? plan.price_yearly_cents : plan.price_monthly_cents;

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <section className="app-card overflow-hidden">
        <div className="bg-gradient-to-br from-emerald-50 via-white to-brand-50 px-6 py-8 text-center sm:px-10">
          <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
            <CircleCheckBig className="h-7 w-7" aria-hidden />
          </div>
          <h1 className="mt-4 text-2xl font-semibold tracking-tight text-slate-900">
            Tarif {plan.name} – Demo aktiviert
          </h1>
          <p className="mt-2 text-sm text-slate-600">
            {formatEuro(price)} {cycle === "yearly" ? "pro Jahr" : "pro Monat"} · so sähe Ihre Buchung aus.
          </p>
          <p className="mx-auto mt-4 inline-flex items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-medium text-sky-800">
            <FlaskConical className="h-3.5 w-3.5" aria-hidden />
            Demo – es wurde nichts berechnet und nichts gespeichert
          </p>
        </div>

        <div className="space-y-5 border-t border-slate-100 px-6 py-6 sm:px-10">
          <div>
            <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-400">Enthalten</h2>
            <div className="mt-3 grid gap-3 sm:grid-cols-2">
              <div className="rounded-xl border border-slate-200 px-4 py-3">
                <p className="text-xs text-slate-500">Benutzer</p>
                <p className="text-lg font-semibold text-slate-900">{formatLimit(plan.limits.users, "")}</p>
              </div>
              <div className="rounded-xl border border-slate-200 px-4 py-3">
                <p className="text-xs text-slate-500">Automation-Sends pro Monat</p>
                <p className="text-lg font-semibold text-slate-900">
                  {formatLimit(plan.limits.automation_sends, "")}
                </p>
              </div>
            </div>
          </div>

          {plan.features.length > 0 ? (
            <ul className="grid gap-x-6 gap-y-3 sm:grid-cols-2">
              {plan.features.map((feature) => (
                <li key={feature.key} className="flex items-start gap-2.5">
                  <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <Check className="h-3 w-3" aria-hidden />
                  </span>
                  <span>
                    <span className="block text-sm font-medium text-slate-900">{feature.label}</span>
                    <span className="block text-xs text-slate-500">{feature.description}</span>
                  </span>
                </li>
              ))}
            </ul>
          ) : null}
        </div>

        <div className="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 px-6 py-4 sm:px-10">
          <Link
            href="/einstellungen/abrechnung"
            className="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            Zurück zur Abrechnung
          </Link>
          <Link
            href="/dashboard"
            className="inline-flex h-10 items-center rounded-lg border border-brand-500 bg-brand-500 px-4 text-sm font-medium text-white hover:bg-brand-600"
          >
            Zum Dashboard
          </Link>
        </div>
      </section>
    </div>
  );
}
