"use client";

import { useState } from "react";
import Link from "next/link";
import { Badge, Button } from "@werkstattos/ui";
import { CustomerConsentEditor } from "@/components/crm/customer-consent-editor";
import { CustomerQuickCreateDialog } from "@/components/crm/customer-quick-create-dialog";
import { CustomerTimeline } from "@/components/crm/customer-timeline";
import { useCustomer } from "@/lib/crm/hooks";

const TABS = [
  { key: "overview", label: "Übersicht", href: (id: string) => `/kunden/${id}` },
  { key: "vehicles", label: "Fahrzeuge", href: (id: string) => `/kunden/${id}?tab=vehicles` },
  { key: "orders", label: "Aufträge", href: (id: string) => `/kunden/${id}?tab=orders` },
  {
    key: "communication",
    label: "Kommunikation",
    href: (id: string) => `/kunden/${id}/kommunikation`,
  },
] as const;

type CustomerCommunicationPageProps = {
  customerId: string;
};

export function CustomerCommunicationPage({ customerId }: CustomerCommunicationPageProps) {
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
            <span>{customer.email ?? "Keine E-Mail"}</span>
          </div>
        </div>
        <Button variant="secondary" onClick={() => setEditOpen(true)}>
          Bearbeiten
        </Button>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-1">
        {TABS.map((tab) => (
          <Link
            key={tab.key}
            href={tab.href(customerId)}
            className={`rounded-t-lg px-3 py-2 text-sm font-medium transition ${
              tab.key === "communication"
                ? "border border-b-0 border-slate-200 bg-white text-brand-800"
                : "text-slate-600 hover:bg-slate-50"
            }`}
          >
            {tab.label}
          </Link>
        ))}
      </div>

      <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
        <CustomerConsentEditor customerId={customerId} />
        <CustomerTimeline customerId={customerId} />
      </div>

      <CustomerQuickCreateDialog
        open={editOpen}
        onOpenChange={setEditOpen}
        customer={customer}
      />
    </div>
  );
}
