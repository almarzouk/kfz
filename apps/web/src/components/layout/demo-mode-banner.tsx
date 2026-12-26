"use client";

import { useEffect, useState } from "react";
import { Eye, Lock } from "lucide-react";
import { useMe } from "@/lib/auth/hooks";
import { subscribeDemoModeBlocked } from "@/lib/demo-mode";

const NOTICE_MS = 4000;

/** Persistent banner for read-only demo users. */
export function DemoModeBanner() {
  const { data: me } = useMe();

  if (!me?.user.is_demo) {
    return null;
  }

  return (
    <div
      role="status"
      className="flex items-center gap-2 bg-sky-700 px-[clamp(16px,2.4vw,36px)] py-1.5 text-sm text-white"
    >
      <Eye className="h-4 w-4 shrink-0" aria-hidden />
      <span className="font-medium">Demo-Modus, Änderungen sind gesperrt</span>
      <span className="hidden text-sky-50 sm:inline">
        Sie sehen eine Beispielwerkstatt mit erfundenen Daten.
      </span>
    </div>
  );
}

/**
 * Short-lived notice shown whenever the API rejects a write with
 * `demo_mode: true`, so blocked actions give feedback instead of failing silently.
 */
export function DemoModeNotice() {
  const [message, setMessage] = useState<string | null>(null);

  useEffect(() => {
    let timer: ReturnType<typeof setTimeout> | undefined;

    const unsubscribe = subscribeDemoModeBlocked((text) => {
      setMessage(text);
      clearTimeout(timer);
      timer = setTimeout(() => setMessage(null), NOTICE_MS);
    });

    return () => {
      unsubscribe();
      clearTimeout(timer);
    };
  }, []);

  if (!message) {
    return null;
  }

  return (
    <div
      role="alert"
      aria-live="assertive"
      className="fixed bottom-20 right-4 z-50 flex max-w-sm items-start gap-3 rounded-xl bg-white px-4 py-3 text-sm text-slate-800 shadow-dropdown md:bottom-6 md:right-6"
    >
      <Lock className="mt-0.5 h-4 w-4 shrink-0 text-sky-600" aria-hidden />
      <div>
        <p className="font-medium">{message}</p>
        <p className="mt-0.5 text-slate-500">Im Demo-Zugang können Daten nur angesehen werden.</p>
      </div>
      <button
        type="button"
        onClick={() => setMessage(null)}
        className="ml-2 text-slate-400 hover:text-slate-600"
        aria-label="Hinweis schließen"
      >
        ×
      </button>
    </div>
  );
}
