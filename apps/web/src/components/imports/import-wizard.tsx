"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { Button, Input } from "@werkstattos/ui";
import {
  useImport,
  useImportCommit,
  useImportDryRun,
  useUpdateImportMapping,
  useUploadImport,
} from "@/lib/imports/hooks";
import { importErrorsUrl } from "@/lib/imports/api";
import type { ImportField, ImportMapping } from "@/lib/imports/types";

const FIELD_LABELS: Record<ImportField, string> = {
  external_id: "Externe Kundennummer",
  type: "Kundentyp",
  first_name: "Vorname",
  last_name: "Nachname",
  company_name: "Firma",
  email: "E-Mail",
  phone: "Telefon",
  mobile: "Mobil",
  consent_sms: "SMS-Einwilligung",
  vehicle_plate: "Kennzeichen",
  vehicle_brand: "Marke",
  vehicle_model: "Modell",
  vehicle_vin: "FIN/VIN",
};

const STEPS = ["upload", "mapping", "dry-run", "commit", "done"] as const;

type Step = (typeof STEPS)[number];

export function ImportWizard() {
  const [step, setStep] = useState<Step>("upload");
  const [importId, setImportId] = useState<string | null>(null);
  const [headers, setHeaders] = useState<string[]>([]);
  const [mapping, setMapping] = useState<ImportMapping>({});

  const upload = useUploadImport();
  const { data: importRecord } = useImport(importId ?? undefined);
  const updateMapping = useUpdateImportMapping(importId ?? "");
  const dryRun = useImportDryRun(importId ?? "");
  const commit = useImportCommit(importId ?? "");

  const activeRecord = importRecord ?? upload.data?.data;
  const stats = activeRecord?.stats;
  const progress = activeRecord?.progress_percent ?? 0;

  // Advance to the summary as soon as the running import reports completion.
  if (importRecord?.status === "completed" && step === "commit") {
    setStep("done");
  }

  const headerOptions = useMemo(
    () => [{ value: "", label: "— nicht zuordnen —" }, ...headers.map((h) => ({ value: h, label: h }))],
    [headers],
  );

  async function handleUpload(file: File) {
    const result = await upload.mutateAsync(file);
    setImportId(result.data.id);
    setHeaders(result.meta.headers);
    setMapping(result.data.mapping ?? {});
    setStep("mapping");
  }

  async function handleDryRun() {
    if (!importId) {
      return;
    }

    await updateMapping.mutateAsync(mapping);
    await dryRun.mutateAsync();
    setStep("dry-run");
  }

  async function handleCommit() {
    if (!importId) {
      return;
    }

    await commit.mutateAsync();
    setStep("commit");
  }

  return (
    <div className="space-y-6">
      <div>
        <Link href="/einstellungen" className="text-sm text-brand-700 hover:underline">
          ← Einstellungen
        </Link>
        <h1 className="mt-2 text-2xl font-semibold tracking-tight text-slate-900">
          CSV-Import
        </h1>
        <p className="mt-1 text-sm text-slate-600">
          Kunden und Fahrzeuge kombiniert importieren. Dubletten werden per externer ID,
          Telefon oder E-Mail erkannt.
        </p>
      </div>

      <div className="flex flex-wrap gap-2">
        {STEPS.map((item) => (
          <span
            key={item}
            className={`rounded-lg px-3 py-1 text-xs font-medium ${
              step === item ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-600"
            }`}
          >
            {item}
          </span>
        ))}
      </div>

      {step === "upload" ? (
        <div className="rounded-xl border border-slate-200 bg-white p-6">
          <label className="block text-sm font-medium text-slate-700">
            CSV-Datei hochladen
          </label>
          <Input
            type="file"
            accept=".csv,text/csv"
            className="mt-2"
            onChange={(event) => {
              const file = event.target.files?.[0];
              if (file) {
                void handleUpload(file);
              }
            }}
          />
          {upload.isPending ? (
            <p className="mt-2 text-sm text-slate-500">Datei wird analysiert…</p>
          ) : null}
          {upload.error ? (
            <p className="mt-2 text-sm text-red-600">{upload.error.message}</p>
          ) : null}
        </div>
      ) : null}

      {step === "mapping" && importId ? (
        <div className="rounded-xl border border-slate-200 bg-white p-6">
          <h2 className="text-base font-semibold text-slate-900">Spalten zuordnen</h2>
          <div className="mt-4 grid gap-3 md:grid-cols-2">
            {(Object.keys(FIELD_LABELS) as ImportField[]).map((field) => (
              <label key={field} className="space-y-1 text-sm">
                <span className="font-medium text-slate-700">{FIELD_LABELS[field]}</span>
                <select
                  className="h-10 w-full rounded-lg border border-slate-200 bg-white px-3"
                  value={mapping[field] ?? ""}
                  onChange={(event) =>
                    setMapping((current) => ({
                      ...current,
                      [field]: event.target.value || null,
                    }))
                  }
                >
                  {headerOptions.map((option) => (
                    <option key={`${field}-${option.value}`} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </select>
              </label>
            ))}
          </div>
          <div className="mt-4">
            <Button onClick={() => void handleDryRun()} disabled={dryRun.isPending}>
              {dryRun.isPending ? "Testlauf…" : "Testlauf starten"}
            </Button>
          </div>
        </div>
      ) : null}

      {(step === "dry-run" || step === "commit" || step === "done") && stats ? (
        <div className="grid gap-4 md:grid-cols-2">
          <div className="rounded-xl border border-slate-200 bg-white p-6">
            <h2 className="text-base font-semibold text-slate-900">Ergebnis</h2>
            <dl className="mt-3 space-y-2 text-sm">
              <div className="flex justify-between">
                <dt>Neue Kunden</dt>
                <dd>{stats.created_customers}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Aktualisierte Kunden</dt>
                <dd>{stats.updated_customers}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Neue Fahrzeuge</dt>
                <dd>{stats.created_vehicles}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Dubletten</dt>
                <dd>{stats.duplicate_rows}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Fehlerhafte Zeilen</dt>
                <dd>{stats.error_rows}</dd>
              </div>
            </dl>

            {step === "dry-run" ? (
              <Button className="mt-4" onClick={() => void handleCommit()} disabled={commit.isPending}>
                Import starten
              </Button>
            ) : null}
          </div>

          <div className="rounded-xl border border-slate-200 bg-white p-6">
            <h2 className="text-base font-semibold text-slate-900">Fortschritt</h2>
            <p className="mt-2 text-sm text-slate-600">
              {activeRecord?.processed_rows ?? 0} / {activeRecord?.total_rows ?? 0} Zeilen
            </p>
            <div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
              <div
                className="h-full bg-brand-600 transition-all"
                style={{ width: `${progress}%` }}
              />
            </div>
            <p className="mt-2 text-xs text-slate-500">Status: {activeRecord?.status}</p>

            {importId && (activeRecord?.error_rows?.length ?? 0) > 0 ? (
              <a
                href={importErrorsUrl(importId)}
                className="mt-4 inline-flex text-sm font-medium text-brand-700 hover:underline"
              >
                Fehlerzeilen herunterladen
              </a>
            ) : null}
          </div>
        </div>
      ) : null}

      {step === "done" ? (
        <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
          Import abgeschlossen. Dubletten wurden aktualisiert, keine doppelten Neuanlagen bei
          gleicher externer ID.
        </div>
      ) : null}
    </div>
  );
}
