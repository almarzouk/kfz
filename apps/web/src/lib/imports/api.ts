import {
  apiFetch,
  apiFetchEnvelope,
  demoModeErrorFrom,
  ensureCsrfCookie,
  getApiBaseUrl,
} from "@/lib/api";
import type { ImportMapping, ImportRecord, ImportUploadResult } from "@/lib/imports/types";

export const importKeys = {
  all: ["imports"] as const,
  detail: (id: string) => [...importKeys.all, id] as const,
};

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : null;
}

export async function uploadImportFile(file: File): Promise<ImportUploadResult> {
  await ensureCsrfCookie();

  const form = new FormData();
  form.append("file", file);
  const xsrf = readCookie("XSRF-TOKEN");

  const response = await fetch(`${getApiBaseUrl()}/imports`, {
    method: "POST",
    credentials: "include",
    headers: {
      Accept: "application/json",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
    },
    body: form,
  });

  const demoError = await demoModeErrorFrom(response);

  if (demoError) {
    throw demoError;
  }

  const body = await response.json();

  if (!response.ok) {
    throw new Error(body?.detail ?? body?.title ?? "Upload fehlgeschlagen");
  }

  return body as ImportUploadResult;
}

export async function fetchImport(id: string): Promise<ImportRecord> {
  return apiFetch<ImportRecord>(`/imports/${id}`);
}

export async function updateImportMapping(
  id: string,
  mapping: ImportMapping,
): Promise<ImportRecord> {
  return apiFetch<ImportRecord>(`/imports/${id}/mapping`, {
    method: "PATCH",
    body: JSON.stringify({ mapping }),
  });
}

export async function runImportDryRun(id: string): Promise<ImportRecord> {
  const envelope = await apiFetchEnvelope<ImportRecord>(`/imports/${id}/dry-run`, {
    method: "POST",
  });

  return envelope.data;
}

export async function commitImport(id: string): Promise<ImportRecord> {
  const envelope = await apiFetchEnvelope<ImportRecord>(`/imports/${id}/commit`, {
    method: "POST",
  });

  return envelope.data;
}

export function importErrorsUrl(id: string): string {
  return `${getApiBaseUrl()}/imports/${id}/errors.csv`;
}
