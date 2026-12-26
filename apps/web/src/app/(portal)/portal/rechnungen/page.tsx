"use client";

import { useState } from "react";
import { PortalShell } from "@/components/portal/portal-shell";
import { formatEuro, openPortalInvoicePdf } from "@/lib/portal/api";
import { invoiceStatus, isOpenInvoice, portalDate } from "@/lib/portal/status";
import { usePortalInvoices, usePortalSession } from "@/lib/portal/hooks";

export default function PortalInvoicesPage() {
  const { data: session } = usePortalSession();
  const { data: invoices, isLoading } = usePortalInvoices();
  const [openingId, setOpeningId] = useState<string | null>(null);
  const [pdfError, setPdfError] = useState<string | null>(null);

  if (!session?.authenticated) {
    return null;
  }

  return (
    <PortalShell branding={session.branding}>
      <div className="portal-main">
        <h1 className="mb-6">Rechnungen</h1>
        {pdfError ? <p className="text-sm text-rose-600">{pdfError}</p> : null}
        {isLoading ? (
          <p className="text-sm text-slate-500">Rechnungen werden geladen…</p>
        ) : (
          <div className="divide-y divide-slate-200 rounded-xl bg-white px-5">
          {invoices?.length === 0 ? <p className="py-5 text-slate-700">Noch keine Rechnungen.</p> : null}
          {invoices?.map((invoice) => (
            <article key={invoice.id} className="py-4">
              <div className="flex items-start justify-between gap-4">
                <div>
                  <p className="font-semibold text-slate-900">{invoice.number ?? "Beleg"}</p>
                  <p className="text-sm text-slate-600">
                    {portalDate(invoice.issue_date)}{invoice.vehicle?.plate ? `, ${invoice.vehicle.plate}` : ""}
                  </p>
                  <p className={`mt-1 text-sm font-semibold ${isOpenInvoice(invoice) ? "text-red-700" : "text-emerald-700"}`}>{invoiceStatus(invoice.status)}</p>
                </div>
                <p className="text-lg font-extrabold tabular-nums text-slate-900">
                  {formatEuro(invoice.totals?.gross_cents ?? 0)}
                </p>
              </div>
              {invoice.has_pdf ? (
                <button
                  type="button"
                  disabled={openingId === invoice.id}
                  onClick={() => {
                    setPdfError(null);
                    setOpeningId(invoice.id);
                    void openPortalInvoicePdf(invoice.id)
                      .catch(() => setPdfError("PDF konnte nicht geöffnet werden."))
                      .finally(() => setOpeningId(null));
                  }}
                  className="mt-3 text-sm font-medium text-brand-700 hover:underline disabled:opacity-60"
                >
                  {openingId === invoice.id ? "PDF wird geladen…" : "PDF öffnen"}
                </button>
              ) : null}
            </article>
          ))}
          </div>
        )}
      </div>
    </PortalShell>
  );
}
