/**
 * Minimal client for the platform-admin API (/api/v1/admin/...).
 *
 * The admin app is served same-origin with the API (Caddy proxies /api/* and
 * /sanctum/* on the admin host), so the default base is the relative /api/v1
 * and the Sanctum session cookie is host-only.
 */
const API_BASE = (process.env.NEXT_PUBLIC_API_URL ?? "/api/v1").replace(/\/$/, "");

export const DEMO_MODE_MESSAGE = "Demo-Modus: Änderungen sind deaktiviert";

export class ApiError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly errors?: Record<string, string[]>,
    /** True when the API rejected a write because the admin is the read-only demo admin. */
    readonly demoMode: boolean = false,
  ) {
    super(message);
    this.name = "ApiError";
  }
}

type ErrorBody = {
  message?: string;
  detail?: string;
  title?: string;
  errors?: Record<string, string[]>;
  demo_mode?: boolean;
} | null;

type Listener = (error: ApiError) => void;

const unauthorizedListeners = new Set<Listener>();
const demoModeListeners = new Set<Listener>();

export function onUnauthorized(listener: Listener): () => void {
  unauthorizedListeners.add(listener);

  return () => unauthorizedListeners.delete(listener);
}

export function onDemoModeBlocked(listener: Listener): () => void {
  demoModeListeners.add(listener);

  return () => demoModeListeners.delete(listener);
}

function url(path: string): string {
  return `${API_BASE}${path.startsWith("/") ? path : `/${path}`}`;
}

function sanctumUrl(): string {
  return API_BASE.startsWith("http") ? `${new URL(API_BASE).origin}/sanctum/csrf-cookie` : "/sanctum/csrf-cookie";
}

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : null;
}

async function ensureCsrfCookie(): Promise<void> {
  if (readCookie("XSRF-TOKEN")) {
    return;
  }

  await fetch(sanctumUrl(), { credentials: "include", headers: { Accept: "application/json" } });
}

function firstValidationMessage(errors?: Record<string, string[]>): string | undefined {
  if (!errors) {
    return undefined;
  }

  for (const messages of Object.values(errors)) {
    if (messages.length > 0) {
      return messages[0];
    }
  }

  return undefined;
}

export type Envelope<T, M = Record<string, unknown>> = { data: T; meta?: M };

export async function request<T, M = Record<string, unknown>>(
  path: string,
  init: { method?: string; body?: unknown; signal?: AbortSignal } = {},
): Promise<Envelope<T, M>> {
  const method = (init.method ?? "GET").toUpperCase();

  if (method !== "GET") {
    await ensureCsrfCookie();
  }

  const xsrf = readCookie("XSRF-TOKEN");
  const response = await fetch(url(path), {
    method,
    credentials: "include",
    signal: init.signal,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-Requested-With": "XMLHttpRequest",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
    },
    body: init.body === undefined ? undefined : JSON.stringify(init.body),
  });

  const body = (await response.json().catch(() => null)) as (Envelope<T, M> & ErrorBody) | null;

  if (!response.ok) {
    const demoMode = response.status === 403 && body?.demo_mode === true;
    const error = new ApiError(
      demoMode
        ? DEMO_MODE_MESSAGE
        : firstValidationMessage(body?.errors) ??
          body?.message ??
          body?.detail ??
          body?.title ??
          `Anfrage fehlgeschlagen (${response.status})`,
      response.status,
      body?.errors,
      demoMode,
    );

    if (demoMode) {
      demoModeListeners.forEach((listener) => listener(error));
    }

    if (response.status === 401) {
      unauthorizedListeners.forEach((listener) => listener(error));
    }

    throw error;
  }

  if (body === null && response.status !== 204) {
    // A 2xx without a JSON body means something in front of the API (proxy,
    // PHP fatal) answered instead of Laravel. Surface it instead of rendering nothing.
    throw new ApiError("Unerwartete Antwort vom Server – bitte erneut versuchen.", response.status);
  }

  return { data: (body?.data ?? (body as unknown)) as T, meta: body?.meta };
}

export function qs(params: Record<string, string | number | null | undefined>): string {
  const search = new URLSearchParams();

  for (const [key, value] of Object.entries(params)) {
    if (value !== null && value !== undefined && value !== "") {
      search.set(key, String(value));
    }
  }

  const query = search.toString();

  return query ? `?${query}` : "";
}
