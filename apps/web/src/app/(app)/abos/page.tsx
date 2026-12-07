"use client";

import { useQuery } from "@tanstack/react-query";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { apiFetchEnvelope } from "@/lib/api";
import { formatEuro } from "@/lib/portal/api";

type SubscriptionProduct = {
  id: string;
  name: string;
  price_cents: number;
  interval: string;
  active: boolean;
};

type CustomerSubscription = {
  id: string;
  status: string;
  started_at: string | null;
  current_period_end: string | null;
  cancel_at: string | null;
  product_snapshot: { name?: string; price_cents?: number };
  vehicle?: { plate: string | null } | null;
};

export default function SubscriptionsPage() {
  const { data: products } = useQuery({
    queryKey: ["subscription-products"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<{ data: SubscriptionProduct[] }>("/subscription-products");

      return envelope.data as unknown as SubscriptionProduct[];
    },
  });

  const { data: subscriptions, isLoading } = useQuery({
    queryKey: ["customer-subscriptions"],
    queryFn: async () => {
      const envelope = await apiFetchEnvelope<{ data: CustomerSubscription[] }>("/customer-subscriptions");

      return envelope.data as unknown as CustomerSubscription[];
    },
  });

  return (
    <FeatureGate feature="subscriptions_module" fallback={<UpsellCard feature="subscriptions_module" />}>
      <div className="space-y-6 p-6">
        <div>
          <h1 className="text-2xl font-semibold">Werkstatt-Abos</h1>
          <p className="text-sm text-slate-600">Produkte und laufende Kundenverträge</p>
        </div>

        {products && products.length > 0 ? (
          <section className="space-y-2">
            <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-500">Produkte</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              {products.map((product) => (
                <article key={product.id} className="rounded-xl border border-slate-200 bg-white p-4">
                  <p className="font-medium text-slate-900">{product.name}</p>
                  <p className="text-sm text-slate-600">
                    {formatEuro(product.price_cents)} / {product.interval === "yearly" ? "Jahr" : "Monat"}
                  </p>
                </article>
              ))}
            </div>
          </section>
        ) : null}

        <section className="space-y-2">
          <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-500">Aktive Verträge</h2>
          {isLoading ? <p className="text-sm text-slate-500">Abos werden geladen…</p> : null}
          {subscriptions?.map((subscription) => (
            <article key={subscription.id} className="rounded-xl border border-slate-200 bg-white p-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                  <p className="font-medium text-slate-900">
                    {subscription.product_snapshot.name ?? "Abo"} · {subscription.vehicle?.plate ?? "—"}
                  </p>
                  <p className="text-sm text-slate-600">
                    {formatEuro(subscription.product_snapshot.price_cents ?? 0)} · seit{" "}
                    {subscription.started_at ?? "—"}
                  </p>
                  {subscription.cancel_at ? (
                    <p className="mt-1 text-xs text-amber-700">Endet am {subscription.cancel_at}</p>
                  ) : null}
                </div>
                <span className="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">
                  {subscription.status}
                </span>
              </div>
            </article>
          ))}
        </section>
      </div>
    </FeatureGate>
  );
}
