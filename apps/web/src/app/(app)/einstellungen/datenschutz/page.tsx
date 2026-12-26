"use client";

import { useMutation, useQuery } from "@tanstack/react-query";
import {
  Alert,
  Badge,
  Button,
  PageHeader,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
} from "@werkstattos/ui";
import { apiFetchEnvelope, csrfHeaders, demoModeErrorFrom, getApiBaseUrl } from "@/lib/api";
import { formatDeDate } from "@/lib/format-date";

type ConsentRow = {
  id: string;
  customer_label: string | null;
  channel: string;
  granted: boolean;
  source: string;
  created_at: string | null;
};

const CHANNELS: Record<string, string> = { email: "E-Mail", email_marketing: "E-Mail", sms: "SMS", whatsapp: "WhatsApp", phone: "Telefon" };
const SOURCES: Record<string, string> = { portal: "Kundenportal", kfz_demo: "Demo-Daten", manual: "In der Werkstatt erfasst", import: "Import" };

async function downloadCompanyData() {
  const response = await fetch(`${getApiBaseUrl()}/settings/gdpr/export`, {
    method: "POST",
    credentials: "include",
    headers: { Accept: "application/zip, application/json", ...(await csrfHeaders()) },
  });

  if (!response.ok) {
    throw (await demoModeErrorFrom(response)) ?? new Error("Der Export ließ sich nicht erstellen. Bitte noch einmal versuchen.");
  }

  const url = URL.createObjectURL(await response.blob());
  const link = document.createElement("a");
  link.href = url;
  link.download = /filename="?([^";]+)"?/.exec(response.headers.get("content-disposition") ?? "")?.[1] ?? "werkstatt-export.zip";
  link.click();
  URL.revokeObjectURL(url);
}

export default function DatenschutzSettingsPage() {
  const consents = useQuery({
    queryKey: ["consent-audit"],
    queryFn: () => apiFetchEnvelope<ConsentRow[], { total: number }>("/settings/gdpr/consent-audit"),
  });
  const download = useMutation({ mutationFn: downloadCompanyData });
  const rows = consents.data?.data ?? [];
  const total = consents.data?.meta?.total ?? rows.length;

  return (
    <div className="flex flex-col gap-5">
      <PageHeader title="Datenschutz" description="Wer wann in welche Nachrichten eingewilligt hat, und ein Export als Datei." />

      <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-6">
        <div className="min-w-0">
          <h2 className="text-lg font-extrabold tracking-tight">Daten mitnehmen</h2>
          <p className="mt-1 text-slate-600">Kundenliste und Einwilligungen in einer ZIP-Datei, dazu die Anzahl der Fahrzeuge und Aufträge.</p>
        </div>
        <Button disabled={download.isPending} onClick={() => download.mutate()}>
          {download.isPending ? "Export wird erstellt" : "Export herunterladen"}
        </Button>
        {download.error ? (
          <Alert variant="destructive" className="w-full">
            {download.error.message}
          </Alert>
        ) : null}
      </section>

      <section className="rounded-xl bg-white p-6">
        <h2 className="text-lg font-extrabold tracking-tight">Einwilligungen</h2>
        {consents.isPending ? (
          <div className="mt-4 h-64 animate-pulse rounded-lg bg-slate-100" aria-hidden />
        ) : consents.isError ? (
          <div role="alert" className="mt-3 flex flex-wrap items-center gap-4 font-semibold">
            Die Einwilligungen ließen sich nicht laden.
            <Button variant="secondary" onClick={() => void consents.refetch()}>
              Noch einmal versuchen
            </Button>
          </div>
        ) : rows.length === 0 ? (
          <p className="mt-2 text-slate-600">Noch keine Einwilligung erfasst.</p>
        ) : (
          <>
            <p className="mt-1 text-slate-600">{total > rows.length ? `Die neuesten ${rows.length} von ${total}` : `${total} Einträge, die neuesten zuerst`}</p>
            <TableContainer className="mt-3">
              <Table>
                <TableHead>
                  <TableRow>
                    <TableHeaderCell>Kunde</TableHeaderCell>
                    <TableHeaderCell>Kanal</TableHeaderCell>
                    <TableHeaderCell>Stand</TableHeaderCell>
                    <TableHeaderCell>Herkunft</TableHeaderCell>
                    <TableHeaderCell>Datum</TableHeaderCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {rows.map((row) => (
                    <TableRow key={row.id}>
                      <TableCell className="font-semibold">{row.customer_label ?? "–"}</TableCell>
                      <TableCell>{CHANNELS[row.channel] ?? row.channel}</TableCell>
                      <TableCell>
                        <Badge variant={row.granted ? "success" : "secondary"}>{row.granted ? "erteilt" : "widerrufen"}</Badge>
                      </TableCell>
                      <TableCell>{SOURCES[row.source] ?? row.source}</TableCell>
                      <TableCell className="tabular-nums">{formatDeDate(row.created_at)}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
          </>
        )}
      </section>
    </div>
  );
}
