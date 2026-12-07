"use client";

import { useState } from "react";
import Link from "next/link";
import { CustomerPortalInviteButton } from "@/components/portal/customer-portal-invite-button";
import { CustomerQuickCreateDialog } from "@/components/crm/customer-quick-create-dialog";
import { DemoSmsButton } from "@/components/demo/demo-sms-button";
import { Badge, Button } from "@werkstattos/ui";
import { useCustomer } from "@/lib/crm/hooks";
import { useVehicles } from "@/lib/vehicles/hooks";
import { useWorkOrders } from "@/lib/work-orders/hooks";
import { statusBadgeVariant } from "@/lib/work-orders/types";

const TABS = [
  { key: "overview", label: "Übersicht" },
  { key: "vehicles", label: "Fahrzeuge" },
  { key: "orders", label: "Aufträge" },
  { key: "communication", label: "Kommunikation" },
] as const;

type CustomerDetailShellProps = {
  customerId: string;
  activeTab?: (typeof TABS)[number]["key"];
};

function CustomerVehiclesTab({ customerId }: { customerId: string }) {
  const { data, isLoading, isError } = useVehicles({
    customer_id: customerId,
    per_page: 50,
  });

  if (isLoading) {
    return <p className="text-sm text-slate-500">Fahrzeuge werden geladen…</p>;
  }

  if (isError) {
    return <p className="text-sm text-rose-600">Fahrzeuge konnten nicht geladen werden.</p>;
  }

  const vehicles = data?.data ?? [];

  if (vehicles.length === 0) {
    return (
      <div className="space-y-3">
        <p className="text-sm text-slate-600">Keine Fahrzeuge für diesen Kunden.</p>
        <Link
          href={`/fahrzeuge?customer_id=${customerId}`}
          className="text-sm font-medium text-brand-700 hover:underline"
        >
          Fahrzeug anlegen →
        </Link>
      </div>
    );
  }

  return (
    <ul className="divide-y divide-slate-100">
      {vehicles.map((vehicle) => (
        <li key={vehicle.id}>
          <Link
            href={`/fahrzeuge/${vehicle.id}`}
            className="flex items-center justify-between gap-4 py-3.5 transition-colors hover:bg-slate-50"
          >
            <div className="min-w-0">
              <p className="truncate text-sm font-semibold text-slate-900">
                {vehicle.plate}
              </p>
              <p className="truncate text-xs text-slate-500">
                {[vehicle.brand, vehicle.model].filter(Boolean).join(" ") || "—"}
              </p>
            </div>
            <Badge variant="secondary">{vehicle.status}</Badge>
          </Link>
        </li>
      ))}
    </ul>
  );
}

function CustomerOrdersTab({ customerId }: { customerId: string }) {
  const { data, isLoading, isError } = useWorkOrders({
    customer_id: customerId,
    per_page: 50,
  });

  if (isLoading) {
    return <p className="text-sm text-slate-500">Aufträge werden geladen…</p>;
  }

  if (isError) {
    return <p className="text-sm text-rose-600">Aufträge konnten nicht geladen werden.</p>;
  }

  const orders = data?.data ?? [];

  if (orders.length === 0) {
    return (
      <div className="space-y-3">
        <p className="text-sm text-slate-600">Keine Aufträge für diesen Kunden.</p>
        <Link
          href="/auftraege"
          className="text-sm font-medium text-brand-700 hover:underline"
        >
          Zu den Aufträgen →
        </Link>
      </div>
    );
  }

  return (
    <ul className="divide-y divide-slate-100">
      {orders.map((order) => (
        <li key={order.id}>
          <Link
            href={`/auftraege/${order.id}`}
            className="flex items-center justify-between gap-4 py-3.5 transition-colors hover:bg-slate-50"
          >
            <div className="min-w-0">
              <p className="truncate text-sm font-semibold text-slate-900">
                {order.number}
              </p>
              <p className="truncate text-xs text-slate-500">
                {order.vehicle_plate ?? "—"}
                {order.scheduled_at ? ` · ${order.scheduled_at}` : ""}
              </p>
            </div>
            <Badge variant={statusBadgeVariant[order.status]} dot>
              {order.status_label ?? order.status}
            </Badge>
          </Link>
        </li>
      ))}
    </ul>
  );
}

export function CustomerDetailShell({
  customerId,
  activeTab = "overview",
}: CustomerDetailShellProps) {
  const { data: customer, isLoading, error } = useCustomer(customerId);
  const [editOpen, setEditOpen] = useState(false);

  if (isLoading) {
    return (
      <div className="flex h-48 items-center justify-center text-sm text-slate-500">
        Kundendaten werden geladen…
      </div>
    );
  }

  if (error || !customer) {
    return (
      <div className="rounded-xl border border-red-200 bg-red-50 p-6 text-sm text-red-700">
        Kunde konnte nicht geladen werden.
        <div className="mt-3">
          <Link
            href="/kunden"
            className="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            Zurück zur Liste
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <Link href="/kunden" className="text-sm text-brand-700 hover:underline">
            ← Alle Kunden
          </Link>
          <h1 className="mt-2 text-2xl font-semibold tracking-tight text-slate-900">
            {customer.display_name}
          </h1>
          <div className="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <Badge variant={customer.type === "business" ? "default" : "secondary"}>
              {customer.type === "business" ? "Gewerblich" : "Privat"}
            </Badge>
            {customer.archived_at ? <Badge variant="secondary">Archiviert</Badge> : null}
            <span>{customer.email ?? "Keine E-Mail"}</span>
            <span>·</span>
            <span>{customer.phone ?? customer.mobile ?? "Kein Telefon"}</span>
          </div>
        </div>
        <div className="flex flex-col items-stretch gap-2 sm:items-end">
          <CustomerPortalInviteButton customerId={customerId} email={customer.email} />
          <DemoSmsButton customerId={customerId} />
          <Button variant="secondary" onClick={() => setEditOpen(true)}>
            Bearbeiten
          </Button>
        </div>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-1">
        {TABS.map((tab) => (
          <Link
            key={tab.key}
            href={
              tab.key === "overview"
                ? `/kunden/${customerId}`
                : tab.key === "communication"
                  ? `/kunden/${customerId}/kommunikation`
                  : `/kunden/${customerId}?tab=${tab.key}`
            }
            className={`rounded-t-lg px-3 py-2 text-sm font-medium transition ${
              activeTab === tab.key
                ? "border border-b-0 border-slate-200 bg-white text-brand-800"
                : "text-slate-600 hover:bg-slate-50"
            }`}
          >
            {tab.label}
          </Link>
        ))}
      </div>

      <div className="rounded-xl border border-slate-200 bg-white p-6">
        {activeTab === "overview" ? (
          <div className="grid gap-6 md:grid-cols-2">
            <section>
              <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
                Kontakt
              </h2>
              <dl className="mt-3 space-y-2 text-sm">
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">E-Mail</dt>
                  <dd className="text-slate-900">{customer.email ?? "—"}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Telefon</dt>
                  <dd className="text-slate-900">{customer.phone ?? "—"}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Mobil</dt>
                  <dd className="text-slate-900">{customer.mobile ?? "—"}</dd>
                </div>
              </dl>
            </section>
            <section>
              <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
                Bezug
              </h2>
              <dl className="mt-3 space-y-2 text-sm">
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Fahrzeuge</dt>
                  <dd className="text-slate-900">{customer.vehicles_count ?? 0}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Aufträge</dt>
                  <dd className="text-slate-900">{customer.work_orders_count ?? 0}</dd>
                </div>
                <div className="flex justify-between gap-4">
                  <dt className="text-slate-500">Quelle</dt>
                  <dd className="text-slate-900">{customer.source ?? "—"}</dd>
                </div>
              </dl>
            </section>
            {customer.notes ? (
              <section className="md:col-span-2">
                <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-500">
                  Notizen
                </h2>
                <p className="mt-3 whitespace-pre-wrap text-sm text-slate-700">{customer.notes}</p>
              </section>
            ) : null}
          </div>
        ) : activeTab === "vehicles" ? (
          <CustomerVehiclesTab customerId={customerId} />
        ) : activeTab === "orders" ? (
          <CustomerOrdersTab customerId={customerId} />
        ) : (
          <p className="text-sm text-slate-600">
            Die Kommunikation finden Sie unter{" "}
            <Link
              href={`/kunden/${customerId}/kommunikation`}
              className="text-brand-700 hover:underline"
            >
              Kommunikation & Einwilligungen
            </Link>
            .
          </p>
        )}
      </div>

      <CustomerQuickCreateDialog
        open={editOpen}
        onOpenChange={setEditOpen}
        customer={customer}
      />
    </div>
  );
}
