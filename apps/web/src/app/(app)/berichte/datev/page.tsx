"use client";

import { useState } from "react";
import { Button, Input, PageHeader, Select } from "@werkstattos/ui";
import { ApiClientError, demoModeErrorFrom } from "@/lib/api";

const MONTHS = Array.from({ length: 12 }, (_, index) => new Date(2026, index, 1).toLocaleDateString("de-DE", { month: "long" }));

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
    <div className="flex flex-col gap-5">
      <PageHeader title="DATEV-Export" description="Buchungsstapel und alle Rechnungen als PDF für das Steuerbüro, in einer ZIP-Datei." />

      <form
        className="flex max-w-2xl flex-wrap items-end gap-3 rounded-xl bg-white p-6"
        onSubmit={(event) => {
          event.preventDefault();
          void handleExport();
        }}
      >
        <label className="flex-1 basis-44 space-y-1.5 font-bold">
          <span className="block text-sm">Monat</span>
          <Select value={month} onChange={(event) => setMonth(Number(event.target.value))}>
            {MONTHS.map((name, index) => (
              <option key={name} value={index + 1}>
                {name}
              </option>
            ))}
          </Select>
        </label>
        <label className="basis-28 space-y-1.5 font-bold">
          <span className="block text-sm">Jahr</span>
          <Input type="number" min={2000} max={2100} value={year} onChange={(event) => setYear(Number(event.target.value))} />
        </label>
        <Button type="submit" className="h-11" disabled={loading}>
          {loading ? "Export wird erstellt…" : "Export herunterladen"}
        </Button>
        {error ? (
          <p role="alert" className="w-full text-sm font-medium text-red-700">
            {error}
          </p>
        ) : null}
      </form>
    </div>
  );
}
