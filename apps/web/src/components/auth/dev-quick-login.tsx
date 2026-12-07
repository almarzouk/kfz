"use client";

import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@werkstattos/ui";
import { ApiClientError } from "@/lib/api";
import { authKeys, login } from "@/lib/auth/api";
import {
  DEV_LOGIN_PASSWORD,
  DEV_QUICK_LOGIN_ACCOUNTS,
  isDevQuickLoginEnabled,
} from "@/lib/auth/dev-accounts";
import { authBootstrapKey } from "@/lib/auth/hooks";
import { getHomeHref } from "@/lib/navigation";

export function DevQuickLogin() {
  const router = useRouter();
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);

  const mutation = useMutation({
    mutationFn: (email: string) =>
      login({
        email,
        password: DEV_LOGIN_PASSWORD,
      }),
    onSuccess: (data) => {
      setError(null);
      queryClient.setQueryData(authKeys.me, data);
      queryClient.setQueryData(authBootstrapKey, { authenticated: true, ...data });
      router.replace(getHomeHref(data.permissions));
    },
    onError: (err: Error) => {
      if (err instanceof ApiClientError && err.status === 429) {
        setError("Zu viele Anmeldeversuche. Bitte kurz warten oder `php artisan db:seed` ausführen.");
        return;
      }

      setError("Dev-Login fehlgeschlagen. Läuft die API? Führen Sie `php artisan db:seed` aus.");
    },
  });

  if (!isDevQuickLoginEnabled) {
    return null;
  }

  return (
    <div className="mt-8 rounded-2xl border border-dashed border-amber-300 bg-amber-50/80 p-4">
      <p className="text-xs font-semibold uppercase tracking-wide text-amber-800">
        Dev-Login
      </p>
      <p className="mt-1 text-xs text-amber-700">
        Ein Klick — kein Passwort nötig. Nur in der Entwicklungsumgebung sichtbar.
      </p>

      <div className="mt-3 grid gap-2 sm:grid-cols-2">
        {DEV_QUICK_LOGIN_ACCOUNTS.map((account) => (
          <Button
            key={account.email}
            type="button"
            variant="outline"
            size="sm"
            className="h-auto flex-col items-start gap-0.5 border-amber-200 bg-white px-3 py-2 text-left hover:border-amber-300 hover:bg-amber-50"
            disabled={mutation.isPending}
            onClick={() => {
              setError(null);
              mutation.mutate(account.email);
            }}
          >
            <span className="font-semibold text-slate-900">{account.label}</span>
            <span className="text-xs font-normal text-slate-500">{account.description}</span>
          </Button>
        ))}
      </div>

      {error ? <p className="mt-3 text-sm text-red-700">{error}</p> : null}

      <p className="mt-3 text-[11px] text-amber-700">
        Super-Admin (Plattform) kommt mit <code className="rounded bg-white px-1">apps/admin</code>{" "}
        in einem späteren Task.
      </p>
    </div>
  );
}
