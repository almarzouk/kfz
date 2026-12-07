"use client";

import { useEffect, useState } from "react";
import { Button } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { formatDurationSeconds } from "@/lib/time/types";
import { useRunningTimer, useStartWorkTimer, useStopWorkTimer } from "@/lib/time/hooks";

function useElapsedSeconds(startedAt: string | undefined, active: boolean): number {
  // Tick a clock while the timer is active and derive the elapsed seconds from it.
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    if (!startedAt || !active) {
      return;
    }

    const timer = window.setInterval(() => setNow(Date.now()), 1000);

    return () => window.clearInterval(timer);
  }, [startedAt, active]);

  if (!startedAt || !active) {
    return 0;
  }

  return Math.max(0, Math.floor((now - new Date(startedAt).getTime()) / 1000));
}

type WorkOrderTimerProps = {
  workOrderId: string;
  workOrderNumber?: string;
};

export function WorkOrderTimer({ workOrderId, workOrderNumber }: WorkOrderTimerProps) {
  const { data: running, isLoading } = useRunningTimer({ refetchInterval: 10_000 });
  const startTimer = useStartWorkTimer();
  const stopTimer = useStopWorkTimer();

  const isRunningHere = running?.work_order_id === workOrderId && running.is_running;
  const elapsed = useElapsedSeconds(running?.started_at, Boolean(isRunningHere));

  return (
    <Can permission="time.track">
      <section className="rounded-xl border border-slate-200 bg-white p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 className="font-semibold text-slate-900">Zeiterfassung</h2>
            <p className="mt-1 text-sm text-slate-500">
              {isRunningHere
                ? `Läuft auf ${workOrderNumber ?? "diesem Auftrag"}`
                : "Arbeitszeit auf diesem Auftrag starten oder stoppen."}
            </p>
          </div>
          {isRunningHere ? (
            <span className="font-mono text-lg font-semibold tabular-nums text-brand-700">
              {formatDurationSeconds(elapsed)}
            </span>
          ) : null}
        </div>

        <div className="mt-4 flex flex-wrap gap-3">
          {isRunningHere ? (
            <Button
              size="lg"
              variant="outline"
              className="min-w-[140px]"
              disabled={stopTimer.isPending}
              loading={stopTimer.isPending}
              onClick={() => void stopTimer.mutateAsync()}
            >
              Stoppen
            </Button>
          ) : (
            <Button
              size="lg"
              className="min-w-[140px]"
              disabled={startTimer.isPending || isLoading}
              loading={startTimer.isPending}
              onClick={() => void startTimer.mutateAsync(workOrderId)}
            >
              Starten
            </Button>
          )}
        </div>
      </section>
    </Can>
  );
}
