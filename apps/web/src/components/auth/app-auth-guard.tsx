"use client";

import { usePathname, useRouter } from "next/navigation";
import { useEffect, type ReactNode } from "react";
import { SuspendedScreen } from "@/components/auth/suspended-screen";
import { ApiClientError } from "@/lib/api";
import { useAuthBootstrap } from "@/lib/auth/hooks";
import type { MePayload } from "@/lib/auth/types";

export function AppAuthGuard({ children }: { children: ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const { data: bootstrap, error, isLoading, isFetching } = useAuthBootstrap();

  const authenticated = bootstrap?.authenticated === true;
  const data = authenticated
    ? (() => {
        const { authenticated: _authenticated, ...me } = bootstrap;
        return me as MePayload;
      })()
    : undefined;

  useEffect(() => {
    if (!isLoading && !isFetching && !authenticated) {
      router.replace("/login");
    }
  }, [authenticated, isFetching, isLoading, router]);

  useEffect(() => {
    if (!data?.onboarding.required || data.onboarding.completed) {
      return;
    }

    if (!pathname.startsWith("/onboarding")) {
      router.replace("/onboarding");
    }
  }, [data, pathname, router]);

  if (isLoading || (isFetching && !bootstrap && !error)) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-600 border-t-transparent" />
      </div>
    );
  }

  if (error instanceof ApiClientError && error.status === 423) {
    return <SuspendedScreen />;
  }

  if (!authenticated) {
    return null;
  }

  if (error instanceof ApiClientError && error.status >= 500) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-surface-canvas p-6">
        <div className="app-card max-w-md p-8 text-center">
          <h1 className="text-lg font-extrabold tracking-tight text-slate-900">
            Backend nicht erreichbar
          </h1>
          <p className="mt-2 text-sm text-slate-600">
            Die API antwortet nicht. Starten Sie den Dev-Stack mit{" "}
            <code className="rounded-lg bg-slate-100 px-1.5 py-0.5 text-[13px]">
              make dev
            </code>
            .
          </p>
          <a
            href="/login"
            className="mt-4 inline-block text-sm font-medium text-brand-700 hover:underline"
          >
            Zur Anmeldung
          </a>
        </div>
      </div>
    );
  }

  if (!data) {
    return null;
  }

  return children;
}
