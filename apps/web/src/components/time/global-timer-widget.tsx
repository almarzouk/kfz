"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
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
    <div className="beam-timer">
      <div className="min-w-0">
        {orderHref ? (
          <Link href={orderHref} className="block truncate">
            <b>{timer.work_order_number ?? "Auftrag"}</b>
          </Link>
        ) : (
          <b>Zeit läuft</b>
        )}
        <span>{formatDurationSeconds(elapsed)}</span>
      </div>
      <button type="button" disabled={stopTimer.isPending} onClick={() => void stopTimer.mutateAsync()}>
        Stopp
      </button>
    </div>
  );
}
