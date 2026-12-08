"use client";

import Link from "next/link";
import { ArrowRight, LogIn } from "lucide-react";
import { useDemoLogin } from "@/components/auth/demo-login";

/**
 * Hero/CTA buttons of the landing page. The demo button only appears when the
 * API offers the one-click login; otherwise only "Anmelden" is shown.
 */
export function DemoCta({ align = "start" }: { align?: "start" | "center" }) {
  const { status, mutation, error, start } = useDemoLogin();
  const demoEnabled = Boolean(status.data?.enabled);

  return (
    <div className={align === "center" ? "flex flex-col items-center" : "flex flex-col items-start"}>
      <div className={`flex flex-wrap gap-3 ${align === "center" ? "justify-center" : ""}`}>
        {demoEnabled ? (
          <button
            type="button"
            data-testid="landing-demo-login"
            onClick={start}
            disabled={mutation.isPending}
            className="inline-flex h-12 items-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white transition hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:opacity-60"
          >
            <LogIn className="size-4" aria-hidden />
            {mutation.isPending ? "Demo wird geöffnet …" : "Demo mit einem Klick öffnen"}
          </button>
        ) : null}
        <Link
          href="/login"
          data-testid="landing-login"
          className={
            demoEnabled
              ? "inline-flex h-12 items-center gap-2 rounded-xl border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-900 transition hover:border-slate-400 hover:bg-slate-50"
              : "inline-flex h-12 items-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white transition hover:bg-brand-700"
          }
        >
          Anmelden
          <ArrowRight className="size-4" aria-hidden />
        </Link>
      </div>
      {demoEnabled ? (
        <p className="mt-3 text-sm text-slate-500">
          Ohne Passwort, schreibgeschützt, mit erfundenen Beispieldaten.
        </p>
      ) : null}
      {error ? (
        <p role="alert" className="mt-2 text-sm text-red-700">
          {error}
        </p>
      ) : null}
    </div>
  );
}
