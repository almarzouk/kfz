import { isDemoModeBody, notifyDemoModeBlocked } from "@/lib/demo-mode";

const API_BASE = process.env.NEXT_PUBLIC_API_URL ?? "/api/v1";

export class ApiClientError extends Error {
  constructor(
    message: string,
    readonly status: number,
    readonly errors?: Record<string, string[]>,
    readonly type?: string,
    /** True when the API rejected a write because the user is a read-only demo user. */
    readonly demoMode: boolean = false,
  ) {
    super(message);
    this.name = "ApiClientError";
  }
}

export type AuthErrorHandler = (error: ApiClientError) => void;

let authErrorHandler: AuthErrorHandler | null = null;

export function setAuthErrorHandler(handler: AuthErrorHandler | null): void {
  authErrorHandler = handler;
}

type ErrorBody = {
  detail?: string;
  title?: string;
  message?: string;
  errors?: Record<string, string[]>;
  type?: string;
} | null;

function toApiClientError(response: Response, body: ErrorBody): ApiClientError {
  const demoMode = response.status === 403 && isDemoModeBody(body);

  const error = new ApiClientError(
    body?.detail ?? body?.title ?? body?.message ?? response.statusText,
    response.status,
    body?.errors,
    body?.type,
    demoMode,
  );

  if (demoMode) {
    notifyDemoModeBlocked(error.message);
  }

  if ([401, 423].includes(response.status)) {
    authErrorHandler?.(error);
  }

  return error;
}

/**
 * For call sites that use fetch() directly (multipart uploads, file downloads):
 * returns an ApiClientError (and shows the demo notice) when the API rejected
 * the request because the user is a read-only demo user.
 */
export async function demoModeErrorFrom(response: Response): Promise<ApiClientError | null> {
  if (response.status !== 403) {
    return null;
  }

  const body = (await response.clone().json().catch(() => null)) as ErrorBody;

  return isDemoModeBody(body) ? toApiClientError(response, body) : null;
}

/**
 * Joins the API base and a path with exactly one slash between them.
 * An empty path returns the base without a trailing slash, so callers can
 * append "/resource" without producing "//resource" (which the API answers with 404).
 */
export function joinApiUrl(base: string, path: string): string {
  const trimmedBase = base.replace(/\/+$/, "");
  const trimmedPath = path.replace(/^\/+/, "");

  return trimmedPath === "" ? trimmedBase : `${trimmedBase}/${trimmedPath}`;
}

function apiRoot(path: string): string {
  if (path.startsWith("http")) {
    return path;
  }

  return joinApiUrl(API_BASE, path);
}

function sanctumUrl(): string {
  if (API_BASE.startsWith("http")) {
    const origin = new URL(API_BASE).origin;

    return `${origin}/sanctum/csrf-cookie`;
  }

  return "/sanctum/csrf-cookie";
}

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[1]) : null;
}

let csrfInitialized = false;

export async function ensureCsrfCookie(): Promise<void> {
  if (csrfInitialized && readCookie("XSRF-TOKEN")) {
    return;
  }

  await fetch(sanctumUrl(), {
    credentials: "include",
    headers: { Accept: "application/json" },
  });

  csrfInitialized = true;
}

/** For writes that use fetch() directly, such as a POST that answers with a file. */
export async function csrfHeaders(): Promise<Record<string, string>> {
  await ensureCsrfCookie();
  const xsrf = readCookie("XSRF-TOKEN");

  return xsrf ? { "X-XSRF-TOKEN": xsrf } : {};
}

export async function apiFetch<T>(
  path: string,
  init?: RequestInit & { skipCsrf?: boolean },
): Promise<T> {
  const { skipCsrf, ...requestInit } = init ?? {};

  if (!skipCsrf && (requestInit.method ?? "GET").toUpperCase() !== "GET") {
    await ensureCsrfCookie();
  }

  const xsrf = readCookie("XSRF-TOKEN");

  const response = await fetch(apiRoot(path), {
    ...requestInit,
    credentials: "include",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
      ...requestInit.headers,
    },
  });

  if (response.status === 204) {
    return undefined as T;
  }

  const body = (await response.json().catch(() => null)) as
    | { data?: T; message?: string; detail?: string; title?: string; errors?: Record<string, string[]>; type?: string }
    | T
    | null;

  if (!response.ok) {
    throw toApiClientError(response, body as ErrorBody);
  }

  if (body !== null && typeof body === "object" && "data" in body) {
    return body.data as T;
  }

  return body as T;
}

export async function apiFetchEnvelope<T, M = Record<string, unknown>>(
  path: string,
  init?: RequestInit & { skipCsrf?: boolean },
): Promise<{ data: T; meta?: M }> {
  const { skipCsrf, ...requestInit } = init ?? {};

  if (!skipCsrf && (requestInit.method ?? "GET").toUpperCase() !== "GET") {
    await ensureCsrfCookie();
  }

  const xsrf = readCookie("XSRF-TOKEN");

  const response = await fetch(apiRoot(path), {
    ...requestInit,
    credentials: "include",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
      ...requestInit.headers,
    },
  });

  const body = (await response.json().catch(() => null)) as
    | { data?: T; meta?: M; detail?: string; title?: string; message?: string; errors?: Record<string, string[]>; type?: string }
    | null;

  if (!response.ok) {
    throw toApiClientError(response, body);
  }

  return {
    data: body?.data as T,
    meta: body?.meta,
  };
}

export function getApiBaseUrl(): string {
  return apiRoot("");
}
