"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Eye, LogIn } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { ApiClientError, apiFetch, ensureCsrfCookie } from "@/lib/api";
import { authKeys, fetchMe } from "@/lib/auth/api";
import { authBootstrapKey } from "@/lib/auth/hooks";
import { getHomeHref } from "@/lib/navigation";

type DemoLoginStatus = { enabled: boolean; accounts: { key: string; role: string }[] };

const LABELS: Record<string, { title: string; description: string }> = {
  werkstatt: {
    title: "Werkstatt als Inhaber ansehen",
    description: "Kfz-Meisterbetrieb Brandt & Söhne · Aufträge, Termine, Rechnungen, Team",
  },
};

/** Shared state of the one-click demo login (status query + login mutation). */
export function useDemoLogin() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);

  const status = useQuery({
    queryKey: ["auth", "demo-login"],
    queryFn: () => apiFetch<DemoLoginStatus>("/auth/demo-login", { skipCsrf: true }),
    staleTime: 60_000,
    retry: false,
  });

  const mutation = useMutation({
    mutationFn: async () => {
      await ensureCsrfCookie();
      await apiFetch("/auth/demo-login", { method: "POST", body: "{}" });
      return fetchMe();
    },
    onSuccess: (data) => {
      queryClient.setQueryData(authKeys.me, data);
      queryClient.setQueryData(authBootstrapKey, { authenticated: true, ...data });
      router.replace(getHomeHref(data.permissions));
    },
    onError: (err: Error) => {
      setError(
        err instanceof ApiClientError && err.status === 429
          ? "Zu viele Anmeldeversuche. Bitte eine Minute warten."
          : "Demo-Anmeldung fehlgeschlagen. Bitte später erneut versuchen.",
      );
    },
  });

  const start = () => {
    setError(null);
    mutation.mutate();
  };

  return { status, mutation, error, start, setError };
}

/**
 * One-click login into the read-only demo workshop. The API decides whether
 * it is offered (KFZ_DEMO_LOGIN_ENABLED) and which account it signs in, so no
 * password ships to the browser.
 */
export function DemoLogin() {
  const { status, mutation, error, start } = useDemoLogin();

  if (!status.data?.enabled) {
    return null;
  }

  return (
    <section
      aria-labelledby="demo-login-title"
      className="mt-8 rounded-2xl border border-brand-200 bg-brand-50/60 p-5"
      data-testid="demo-login"
    >
      <h2 id="demo-login-title" className="text-sm font-semibold text-slate-900">
        Demo ausprobieren
      </h2>
      <p className="mt-1 text-sm text-slate-600">
        Ein Klick meldet Sie ohne Passwort mit einem schreibgeschützten Demo-Zugang an. Alle Daten sind
        erfunden.
      </p>

      <ul className="mt-4 grid gap-2">
        {status.data.accounts.map((account) => {
          const label = LABELS[account.key] ?? { title: "Demo-Zugang", description: "" };

          return (
            <li key={account.key}>
              <button
                type="button"
                data-testid={`demo-login-${account.key}`}
                disabled={mutation.isPending}
                onClick={start}
                className="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-brand-300 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-60"
              >
                <span>
                  <span className="block text-sm font-semibold text-slate-900">{label.title}</span>
                  <span className="block text-xs text-slate-500">{label.description}</span>
                </span>
                <LogIn className="size-4 shrink-0 text-brand-700" aria-hidden />
              </button>
            </li>
          );
        })}
      </ul>

      {error ? (
        <p role="alert" className="mt-3 text-sm text-red-700">
          {error}
        </p>
      ) : null}

      <p className="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
        <Eye className="size-3.5" aria-hidden />
        Demo-Zugänge können alles ansehen, aber nichts ändern.
      </p>
    </section>
  );
}
