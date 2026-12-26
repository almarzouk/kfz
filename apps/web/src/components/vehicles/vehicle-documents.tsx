"use client";

import { useRef, useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import {
  useUploadVehicleDocument,
  useVehicleDocumentDownload,
  useVehicleDocuments,
} from "@/lib/vehicles/hooks";
import type { VehicleDocument } from "@/lib/vehicles/types";

const categoryOptions = [
  { value: "fahrzeugschein", label: "Fahrzeugschein" },
  { value: "hu_bericht", label: "HU-Bericht" },
  { value: "other", label: "Sonstiges" },
] as const;

function formatSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;

  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatWhen(value?: string | null): string {
  if (!value) return "–";

  return new Intl.DateTimeFormat("de-DE", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
}

type VehicleDocumentsProps = {
  vehicleId: string;
};

export function VehicleDocuments({ vehicleId }: VehicleDocumentsProps) {
  const fileInputRef = useRef<HTMLInputElement>(null);
  const { data = [], isLoading } = useVehicleDocuments(vehicleId);
  const uploadDocument = useUploadVehicleDocument(vehicleId);
  const downloadDocument = useVehicleDocumentDownload(vehicleId);
  const [title, setTitle] = useState("");
  const [category, setCategory] = useState<(typeof categoryOptions)[number]["value"]>("other");
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [error, setError] = useState<string | null>(null);

  async function handleUpload() {
    if (!selectedFile || !title.trim()) {
      setError("Bitte Titel und Datei auswählen.");
      return;
    }

    setError(null);

    try {
      await uploadDocument.mutateAsync({
        file: selectedFile,
        title: title.trim(),
        category,
      });
      setTitle("");
      setSelectedFile(null);
      setCategory("other");
      if (fileInputRef.current) {
        fileInputRef.current.value = "";
      }
    } catch {
      setError("Upload fehlgeschlagen.");
    }
  }

  async function handleDownload(document: VehicleDocument) {
    const result = await downloadDocument.mutateAsync(document.id);
    window.open(result.url, "_blank", "noopener,noreferrer");
  }

  return (
    <div className="rounded-xl bg-white p-4">
      <h2 className="font-semibold text-slate-900">Dokumente</h2>
      <p className="mt-1 text-sm text-slate-600">
        PDF oder Bild. Der Link zum Herunterladen gilt nur kurz.
      </p>

      <div className="mt-4 space-y-3 rounded-lg bg-slate-50 p-4">
        <Input
          aria-label="Titel des Dokuments"
          placeholder="Titel (z. B. Fahrzeugschein)"
          value={title}
          onChange={(event) => setTitle(event.target.value)}
        />
        <select
          aria-label="Art des Dokuments"
          className="h-11 w-full rounded-lg border border-slate-500 bg-white px-3 text-base"
          value={category}
          onChange={(event) =>
            setCategory(event.target.value as (typeof categoryOptions)[number]["value"])
          }
        >
          {categoryOptions.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
        <Input
          ref={fileInputRef}
          type="file"
          aria-label="Datei auswählen"
          accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
          onChange={(event) => setSelectedFile(event.target.files?.[0] ?? null)}
        />
        <Button
          type="button"
          size="sm"
          disabled={uploadDocument.isPending}
          onClick={handleUpload}
        >
          Hochladen
        </Button>
        {error ? <p className="text-sm text-red-600">{error}</p> : null}
      </div>

      {isLoading ? (
        <p className="mt-4 text-sm text-slate-500">Dokumente werden geladen…</p>
      ) : data.length === 0 ? (
        <p className="mt-4 text-sm text-slate-500">Noch keine Dokumente hochgeladen.</p>
      ) : (
        <ul className="mt-4 divide-y divide-slate-100">
          {data.map((document) => (
            <li key={document.id} className="flex items-center justify-between gap-3 py-3">
              <div className="min-w-0">
                <p className="truncate font-medium text-slate-900">{document.title}</p>
                <p className="text-[13px] text-slate-500">
                  {document.original_filename} · {formatSize(document.size_bytes)} ·{" "}
                  {formatWhen(document.created_at)}
                </p>
              </div>
              <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={downloadDocument.isPending}
                onClick={() => handleDownload(document)}
              >
                Download
              </Button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
