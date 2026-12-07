"use client";

import { useEffect, useRef, useState } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { apiFetchEnvelope } from "@/lib/api";

type NotificationRow = {
  id: string;
  data: { title?: string; message?: string; body?: string };
  read_at: string | null;
  created_at: string | null;
};

export function NotificationBell() {
  const queryClient = useQueryClient();
  const panelRef = useRef<HTMLDivElement>(null);
  const [open, setOpen] = useState(false);

  const { data: notificationsEnvelope } = useQuery({
    queryKey: ["notifications"],
    queryFn: async () =>
      apiFetchEnvelope<NotificationRow[], { unread_count: number }>("/notifications?unread_only=0"),
    refetchInterval: 30_000,
  });

  const markAll = useMutation({
    mutationFn: () => apiFetchEnvelope("/notifications/read-all", { method: "POST" }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ["notifications"] }),
  });

  const unread = notificationsEnvelope?.meta?.unread_count ?? 0;
  const notifications = notificationsEnvelope?.data ?? [];

  useEffect(() => {
    function handleClickOutside(event: MouseEvent) {
      if (panelRef.current && !panelRef.current.contains(event.target as Node)) {
        setOpen(false);
      }
    }

    if (open) {
      document.addEventListener("mousedown", handleClickOutside);
    }

    return () => document.removeEventListener("mousedown", handleClickOutside);
  }, [open]);

  return (
    <div ref={panelRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((current) => !current)}
        className="relative flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-slate-600 transition-all duration-200 hover:border-slate-300 hover:bg-slate-50"
        aria-label={`Benachrichtigungen${unread > 0 ? ` (${unread} ungelesen)` : ""}`}
        aria-expanded={open}
      >
        <svg className="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden>
          <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" />
        </svg>
        {unread > 0 ? (
          <span className="absolute right-2.5 top-2.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
            {unread > 9 ? "9+" : unread}
          </span>
        ) : null}
      </button>

      {open ? (
        <div className="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white">
          <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p className="text-sm font-semibold text-slate-900">Benachrichtigungen</p>
            {unread > 0 ? (
              <button
                type="button"
                onClick={() => markAll.mutate()}
                disabled={markAll.isPending}
                className="text-xs font-medium text-brand-700 hover:underline disabled:opacity-50"
              >
                Alle gelesen
              </button>
            ) : null}
          </div>
          <ul className="max-h-80 overflow-y-auto">
            {notifications.length === 0 ? (
              <li className="px-4 py-6 text-center text-sm text-slate-500">Keine Benachrichtigungen</li>
            ) : (
              notifications.map((notification) => (
                <li
                  key={notification.id}
                  className={`border-b border-slate-50 px-4 py-3 text-sm ${
                    notification.read_at ? "text-slate-500" : "bg-brand-50/40 text-slate-900"
                  }`}
                >
                  <p className="font-medium">
                    {notification.data.title ?? "Benachrichtigung"}
                  </p>
                  {notification.data.message ?? notification.data.body ? (
                    <p className="mt-0.5 text-xs text-slate-600">
                      {notification.data.message ?? notification.data.body}
                    </p>
                  ) : null}
                </li>
              ))
            )}
          </ul>
        </div>
      ) : null}
    </div>
  );
}
