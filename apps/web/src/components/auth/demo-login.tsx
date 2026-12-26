"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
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
    description: "Kfz-Meisterbetrieb Brandt & Söhne",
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
    <section aria-labelledby="demo-login-title" data-testid="demo-login">
      <h2 id="demo-login-title" className="mb-3 text-xl font-extrabold tracking-tight text-slate-900">
        Demo ausprobieren
      </h2>

      <ul className="grid gap-2">
        {status.data.accounts.map((account) => {
          const label = LABELS[account.key] ?? { title: "Demo-Zugang", description: "" };

          return (
            <li key={account.key}>
              <button
                type="button"
                data-testid={`demo-login-${account.key}`}
                disabled={mutation.isPending}
                onClick={start}
                className="demo-door"
              >
                <b>{label.title}</b>
                {label.description ? <span>{label.description}</span> : null}
              </button>
            </li>
          );
        })}
      </ul>

      {error ? (
        <p role="alert" className="mt-3 text-sm font-semibold text-red-700">
          {error}
        </p>
      ) : null}

      <p className="mt-3 text-sm text-slate-600">
        Ein Klick ohne Passwort. Der Zugang darf alles ansehen und nichts ändern, alle Daten sind erfunden.
      </p>
    </section>
  );
}
