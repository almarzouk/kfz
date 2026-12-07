"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { Clock } from "lucide-react";
import { Button } from "@werkstattos/ui";
import { useMe } from "@/lib/auth/hooks";
import { formatDurationSeconds } from "@/lib/time/types";
import { useRunningTimer, useStopWorkTimer } from "@/lib/time/hooks";

function useElapsedSeconds(startedAt: string | undefined): number {
  // Tick a clock while a timer runs and derive the elapsed seconds from it.
  const [now, setNow] = useState(() => Date.now());

  useEffect(() => {
    if (!startedAt) {
      return;
    }

    const timer = window.setInterval(() => setNow(Date.now()), 1000);

    return () => window.clearInterval(timer);
  }, [startedAt]);

  if (!startedAt) {
    return 0;
  }

  return Math.max(0, Math.floor((now - new Date(startedAt).getTime()) / 1000));
}

export function GlobalTimerWidget() {
  const { data: me } = useMe();
  const { data: running } = useRunningTimer({ refetchInterval: 15_000 });
  const stopTimer = useStopWorkTimer();
  const timer = running ?? me?.running_timer;
  const elapsed = useElapsedSeconds(timer?.started_at);

  if (!timer?.started_at) {
    return null;
  }

  const orderHref = timer.work_order_id ? `/auftraege/${timer.work_order_id}` : undefined;

  return (
    <div className="flex items-center gap-2 rounded-xl border border-brand-200/80 bg-brand-50/60 py-1.5 pl-3 pr-1.5">
      <Clock className="h-4 w-4 shrink-0 text-brand-600" />
      <div className="min-w-0 text-left">
        {orderHref ? (
          <Link href={orderHref} className="block truncate text-xs font-semibold text-brand-800">
            {timer.work_order_number ?? "Auftrag"}
          </Link>
        ) : (
          <span className="block truncate text-xs font-semibold text-brand-800">Timer läuft</span>
        )}
        <span className="font-mono text-[11px] tabular-nums text-brand-700">
          {formatDurationSeconds(elapsed)}
        </span>
      </div>
      <Button
        size="sm"
        variant="outline"
        className="h-8 shrink-0 border-brand-200 bg-white px-2.5 text-xs"
        disabled={stopTimer.isPending}
        loading={stopTimer.isPending}
        onClick={() => void stopTimer.mutateAsync()}
      >
        Stopp
      </Button>
    </div>
  );
}
