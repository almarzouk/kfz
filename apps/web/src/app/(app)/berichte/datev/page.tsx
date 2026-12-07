"use client";

import { useState } from "react";
import { ApiClientError, demoModeErrorFrom } from "@/lib/api";

function downloadFilename(contentDisposition: string | null, fallback: string): string {
  if (contentDisposition === null) {
    return fallback;
  }

  const match = /filename="([^"]+)"/.exec(contentDisposition);

  return match?.[1] ?? fallback;
}

export default function DatevExportPage() {
  const [year, setYear] = useState(new Date().getFullYear());
  const [month, setMonth] = useState(new Date().getMonth() + 1);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function handleExport() {
    setLoading(true);
    setError(null);

    try {
      const response = await fetch(
        `/api/v1/datev/export?year=${year}&month=${month}`,
        {
          credentials: "include",
          headers: { Accept: "application/zip, application/json" },
        },
      );

      if (!response.ok) {
        const demoError = await demoModeErrorFrom(response);

        if (demoError) {
          throw demoError;
        }

        const body = (await response.json().catch(() => null)) as {
          detail?: string;
          title?: string;
        } | null;

        throw new ApiClientError(
          body?.detail ?? body?.title ?? "DATEV-Export fehlgeschlagen.",
          response.status,
        );
      }

      const blob = await response.blob();
      const objectUrl = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = objectUrl;
      link.download = downloadFilename(
        response.headers.get("content-disposition"),
        `datev-${year}-${String(month).padStart(2, "0")}.zip`,
      );
      link.click();
      URL.revokeObjectURL(objectUrl);
    } catch (err) {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "DATEV-Export fehlgeschlagen. Bitte erneut versuchen.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="mx-auto max-w-lg flex flex-col gap-5">
      <div>
        <h1 className="text-2xl font-semibold">DATEV-Export</h1>
        <p className="text-sm text-slate-600">Buchungsstapel (EXTF) + PDF-ZIP für den Steuerberater</p>
      </div>

      <div className="grid grid-cols-2 gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-slate-600">Jahr</span>
          <input
            type="number"
            value={year}
            onChange={(e) => setYear(Number(e.target.value))}
            className="w-full rounded-lg border border-slate-200 px-3 py-2"
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-slate-600">Monat</span>
          <input
            type="number"
            min={1}
            max={12}
            value={month}
            onChange={(e) => setMonth(Number(e.target.value))}
            className="w-full rounded-lg border border-slate-200 px-3 py-2"
          />
        </label>
      </div>

      <button
        type="button"
        disabled={loading}
        onClick={() => void handleExport()}
        className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700 disabled:opacity-50"
      >
        {loading ? "Export wird erstellt…" : "Export herunterladen"}
      </button>

      {error ? <p className="text-sm text-red-700">{error}</p> : null}
    </div>
  );
}
