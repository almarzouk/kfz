"use client";

import { PortalShell } from "@/components/portal/portal-shell";
import { formatEuro } from "@/lib/portal/api";
import { portalDate, subscriptionStatus } from "@/lib/portal/status";
import {
  useCancelPortalSubscription,
  usePortalSession,
  usePortalSubscriptions,
} from "@/lib/portal/hooks";

export default function PortalSubscriptionsPage() {
  const { data: session } = usePortalSession();
  const { data: subscriptions, isLoading } = usePortalSubscriptions();
  const cancelMutation = useCancelPortalSubscription();

  if (!session?.authenticated) {
    return null;
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="portal-main space-y-4">
        <h1 className="mb-6">Meine Abos</h1>
        {isLoading ? (
          <p className="text-sm text-slate-500">Abos werden geladen…</p>
        ) : subscriptions && subscriptions.length > 0 ? (
          subscriptions.map((subscription) => (
              <article key={subscription.id} className="rounded-xl bg-white p-4">
                <div className="flex items-start justify-between gap-4">
                  <div>
                    <p className="font-semibold text-slate-900">
                      {subscription.product_snapshot.name ?? "Abo"}
                    </p>
                    <p className="text-sm text-slate-600">
                      {subscription.vehicle?.plate ? `${subscription.vehicle.plate}, ` : ""}{formatEuro(subscription.product_snapshot.price_cents ?? 0)}
                    </p>
                    <p className="mt-1 text-sm text-slate-500">Status: {subscriptionStatus(subscription.status)}</p>
                    {subscription.cancel_at ? (
                      <p className="mt-1 text-sm text-amber-700">Endet am {portalDate(subscription.cancel_at)}</p>
                    ) : null}
                  </div>
                </div>
                {subscription.status === "active" && !subscription.cancel_at ? (
                  <button
                    type="button"
                    disabled={cancelMutation.isPending}
                    onClick={() => cancelMutation.mutate(subscription.id)}
                    className="mt-3 rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 disabled:opacity-50"
                  >
                    Abo kündigen
                  </button>
                ) : null}
                {cancelMutation.isSuccess && cancelMutation.variables === subscription.id ? (
                  <p className="mt-2 text-sm text-emerald-700">Kündigung eingegangen.</p>
                ) : null}
              </article>
            ))
        ) : (
          <p className="text-sm text-slate-500">Keine Abos vorhanden.</p>
        )}
      </div>
    </PortalShell>
  );
}
