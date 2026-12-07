"use client";

import Link from "next/link";
import { featureLabel, featureCatalog } from "@/lib/features";

type UpsellCardProps = {
  feature: string;
};

export function UpsellCard({ feature }: UpsellCardProps) {
  const meta = featureCatalog[feature];
  const label = featureLabel(feature);
  const requiredPlan = meta?.requiredPlan ?? "Professional";

  return (
    <div className="mx-auto max-w-lg rounded-xl border border-slate-200 bg-white p-8 text-center">
      <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-100 text-brand-700">
        <svg
          className="h-6 w-6"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.75"
          aria-hidden
        >
          <path d="M12 2l3.09 6.26L22 9.27l-5 4.87L18.18 22 12 18.77 5.82 22 7 14.14l-5-4.87 6.91-1.01L12 2z" />
        </svg>
      </div>
      <h2 className="mt-5 text-xl font-semibold tracking-tight text-slate-900">
        {label}
      </h2>
      <p className="mt-2 text-sm text-slate-600">
        {meta?.description ??
          "Diese Funktion ist in Ihrem aktuellen Plan nicht enthalten."}
      </p>
      <p className="mt-4 text-xs font-medium uppercase tracking-wider text-brand-700">
        Verfügbar ab {requiredPlan}
      </p>
      <Link
        href="/einstellungen/abrechnung"
        className="mt-6 inline-flex items-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-brand-700"
      >
        Plan upgraden
      </Link>
    </div>
  );
}
