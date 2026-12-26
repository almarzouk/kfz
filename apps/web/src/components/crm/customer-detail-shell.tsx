"use client";

import { useState } from "react";
import Link from "next/link";
import { CustomerPortalInviteButton } from "@/components/portal/customer-portal-invite-button";
import { CustomerQuickCreateDialog } from "@/components/crm/customer-quick-create-dialog";
import { DemoSmsButton } from "@/components/demo/demo-sms-button";
import { Badge, Button, ParkedCar, carFrom } from "@werkstattos/ui";
import { RecordHeader } from "@/components/layout/record-header";
import { formatDeDate } from "@/lib/format-date";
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
          Fahrzeug anlegen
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
            <ParkedCar
              car={carFrom([vehicle.brand, vehicle.model].filter(Boolean).join(" "), vehicle.color, vehicle.plate)}
              plate={vehicle.plate}
              className="h-auto w-24 shrink-0"
            />
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-semibold text-slate-900">
                {vehicle.plate}
              </p>
              <p className="truncate text-[13px] text-slate-500">
                {[vehicle.brand, vehicle.model].filter(Boolean).join(" ") || "–"}
              </p>
            </div>
            {vehicle.status === "active" ? null : <Badge variant="secondary">{vehicle.status}</Badge>}
          </Link>
        </li>
      ))}
    </ul>
  );
}

const RECENT_ORDERS = 5;

/** The customer's cars side by side, each a way into its record. */
function CustomerGarage({ customerId }: { customerId: string }) {
  const { data, isLoading, isError } = useVehicles({ customer_id: customerId, per_page: 50 });
  const vehicles = data?.data ?? [];

  if (isLoading) return <div className="h-64 animate-pulse rounded-xl bg-white" aria-hidden />;

  return (
    <section className="garage" aria-label="Fahrzeuge des Kunden">
      {vehicles.length ? (
        <ul>
          {vehicles.map((vehicle) => {
            const model = [vehicle.brand, vehicle.model].filter(Boolean).join(" ");

            return (
              <li key={vehicle.id}>
                <Link href={`/fahrzeuge/${vehicle.id}`}>
                  <ParkedCar car={carFrom(model, vehicle.color, vehicle.plate)} plate={vehicle.plate} />
                  <b>{vehicle.plate}</b>
                  <span>{model || "Ohne Modell"}</span>
                </Link>
              </li>
            );
          })}
        </ul>
      ) : (
        <p>{isError ? "Fahrzeuge konnten nicht geladen werden." : "Noch kein Fahrzeug hinterlegt."}</p>
      )}
    </section>
  );
}

function FactList({ rows }: { rows: [string, string | null | undefined][] }) {
  return (
    <dl className="mt-2 divide-y divide-slate-200">
      {rows.map(([label, value]) => (
        <div key={label} className="flex justify-between gap-4 py-2.5">
          <dt className="text-slate-600">{label}</dt>
          <dd className="min-w-0 break-words text-right font-semibold">{value || "–"}</dd>
        </div>
      ))}
    </dl>
  );
}

function CustomerOrdersTab({ customerId, limit = 50 }: { customerId: string; limit?: number }) {
  const { data, isLoading, isError } = useWorkOrders({
    customer_id: customerId,
    per_page: limit,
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
          Zu den Aufträgen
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
              <p className="truncate text-[13px] text-slate-500">
                {order.vehicle_plate ?? "–"}
                {order.scheduled_at ? `, ${formatDeDate(order.scheduled_at)}` : ""}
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
      <div className="rounded-xl bg-white p-6">
        <h1 className="text-xl font-extrabold text-red-700">Kunde konnte nicht geladen werden.</h1>
        <div className="mt-3">
          <Link
            href="/kunden"
            className="inline-flex h-10 items-center rounded-lg border border-slate-400 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            Zurück zur Liste
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <RecordHeader
        title={customer.display_name}
        badge={
          <>
            <Badge variant="secondary">{customer.type === "business" ? "Gewerblich" : "Privat"}</Badge>
            {customer.archived_at ? <Badge variant="warning">Archiviert</Badge> : null}
          </>
        }
        facts={[customer.email ?? "Keine E-Mail", customer.phone ?? customer.mobile ?? "Kein Telefon"]}
        actions={
          <>
            <DemoSmsButton customerId={customerId} />
            <CustomerPortalInviteButton customerId={customerId} email={customer.email} />
            <Button variant="secondary" onClick={() => setEditOpen(true)}>
              Bearbeiten
            </Button>
          </>
        }
      />

      <nav aria-label="Bereiche des Kunden" className="flex flex-wrap gap-1 self-start rounded-xl bg-white p-1">
        {TABS.map((tab) => (
          <Link
            key={tab.key}
            aria-current={activeTab === tab.key ? "page" : undefined}
            href={
              tab.key === "overview"
                ? `/kunden/${customerId}`
                : tab.key === "communication"
                  ? `/kunden/${customerId}/kommunikation`
                  : `/kunden/${customerId}?tab=${tab.key}`
            }
            className="flex min-h-10 items-center rounded-md px-4 text-sm font-semibold hover:bg-slate-100 aria-[current=page]:bg-slate-800 aria-[current=page]:text-white"
          >
            {tab.label}
          </Link>
        ))}
      </nav>

      {activeTab === "overview" ? (
        <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
          <CustomerGarage customerId={customerId} />
          <section className="rounded-xl bg-white p-6">
            <h2 className="text-lg font-extrabold tracking-tight">Kontakt</h2>
            <FactList
              rows={[
                ["E-Mail", customer.email],
                ["Telefon", customer.phone],
                ["Mobil", customer.mobile],
                ["Quelle", customer.source === "kfz_demo" ? "Demo-Daten" : customer.source],
              ]}
            />
            {customer.notes ? (
              <>
                <h2 className="mt-6 text-lg font-extrabold tracking-tight">Notizen</h2>
                <p className="mt-2 whitespace-pre-wrap text-slate-700">{customer.notes}</p>
              </>
            ) : null}
          </section>
          <section className="rounded-xl bg-white p-6 lg:col-span-2">
            <div className="flex flex-wrap items-baseline justify-between gap-3">
              <h2 className="text-lg font-extrabold tracking-tight">Letzte Aufträge</h2>
              {(customer.work_orders_count ?? 0) > RECENT_ORDERS ? (
                <Link href={`/kunden/${customerId}?tab=orders`} className="font-bold underline underline-offset-4">
                  Alle {customer.work_orders_count} Aufträge
                </Link>
              ) : null}
            </div>
            <div className="mt-2">
              <CustomerOrdersTab customerId={customerId} limit={RECENT_ORDERS} />
            </div>
          </section>
        </div>
      ) : (
      <div className="rounded-xl bg-white p-6">
        {activeTab === "vehicles" ? (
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
      )}

      <CustomerQuickCreateDialog
        open={editOpen}
        onOpenChange={setEditOpen}
        customer={customer}
      />
    </div>
  );
}
