"use client";

import { useState } from "react";
import { PortalShell } from "@/components/portal/portal-shell";
import { formatEuro, openPortalInvoicePdf } from "@/lib/portal/api";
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
      <div className="mx-auto max-w-3xl space-y-4 px-4 py-8">
        <h1 className="text-xl font-semibold text-slate-900">Rechnungen</h1>
        {pdfError ? <p className="text-sm text-rose-600">{pdfError}</p> : null}
        {isLoading ? (
          <p className="text-sm text-slate-500">Rechnungen werden geladen…</p>
        ) : (
          invoices?.map((invoice) => (
            <article key={invoice.id} className="rounded-xl border border-slate-200 bg-white p-4">
              <div className="flex items-start justify-between gap-4">
                <div>
                  <p className="font-semibold text-slate-900">{invoice.number ?? "Beleg"}</p>
                  <p className="text-sm text-slate-600">
                    {invoice.issue_date ?? "—"} · {invoice.vehicle?.plate ?? "—"}
                  </p>
                  <p className="mt-1 text-sm text-slate-500">{invoice.status}</p>
                </div>
                <p className="font-medium text-slate-900">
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
          ))
        )}
      </div>
    </PortalShell>
  );
}
