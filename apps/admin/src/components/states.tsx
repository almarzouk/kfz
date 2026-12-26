"use client";

import { AlertTriangle, RefreshCw } from "lucide-react";
import { Button, Card, EmptyState, Skeleton, SkeletonCard } from "@werkstattos/ui";
import type { ApiError } from "@/lib/api";

export function ErrorState({ error, onRetry }: { error: ApiError | Error; onRetry?: () => void }) {
  return (
    <Card className="flex flex-col items-center px-6 py-12 text-center">
      <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-rose-50 text-rose-500">
        <AlertTriangle className="h-6 w-6" aria-hidden />
      </div>
      <h3 className="mt-4 text-lg font-extrabold tracking-tight text-slate-900">Daten konnten nicht geladen werden</h3>
      <p className="mt-1 max-w-md text-sm text-slate-500">{error.message}</p>
      {onRetry ? (
        <Button variant="outline" size="sm" className="mt-5" onClick={onRetry}>
          <RefreshCw className="h-4 w-4" aria-hidden />
          Erneut versuchen
        </Button>
      ) : null}
    </Card>
  );
}

export function TableSkeleton({ rows = 6 }: { rows?: number }) {
  return (
    <div className="space-y-2 p-4" aria-busy="true" aria-label="Wird geladen">
      {Array.from({ length: rows }).map((_, index) => (
        <Skeleton key={index} className="h-11 w-full" />
      ))}
    </div>
  );
}

export function KpiSkeleton({ count = 4 }: { count?: number }) {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-busy="true" aria-label="Wird geladen">
      {Array.from({ length: count }).map((_, index) => (
        <SkeletonCard key={index} className="rounded-xl" />
      ))}
    </div>
  );
}

export function TableEmpty({ title, description, icon }: { title: string; description?: string; icon?: React.ReactNode }) {
  return <EmptyState className="py-14" icon={icon} title={title} description={description} />;
}

/** Thin loading bar shown over a table while a new page/filter loads. */
export function RefetchBar({ active }: { active: boolean }) {
  return (
    <div className="h-0.5 w-full overflow-hidden bg-transparent" aria-hidden>
      {active ? <div className="h-full w-1/3 animate-[slide-up_0.8s_ease-in-out_infinite] bg-brand-400" /> : null}
    </div>
  );
}
