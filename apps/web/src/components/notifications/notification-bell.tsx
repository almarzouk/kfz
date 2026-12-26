"use client";

import { useEffect, useRef, useState } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { ToolIcon } from "@werkstattos/ui";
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
        className="beam-icon"
        aria-label={`Benachrichtigungen${unread > 0 ? ` (${unread} ungelesen)` : ""}`}
        aria-expanded={open}
      >
        <ToolIcon name="bell" className="size-[21px]" />
        {unread > 0 ? <span className="beam-count">{unread > 9 ? "9+" : unread}</span> : null}
      </button>

      {open ? (
        <div className="beam-pop !w-80 max-sm:!fixed max-sm:!inset-x-3 max-sm:!top-[62px] max-sm:!w-auto">
          <div className="flex items-center justify-between px-3 py-2.5">
            <p className="text-base font-extrabold text-slate-900">Benachrichtigungen</p>
            {unread > 0 ? (
              <button
                type="button"
                onClick={() => markAll.mutate()}
                disabled={markAll.isPending}
                className="rounded-md px-2 py-1 text-sm font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50"
              >
                Alle gelesen
              </button>
            ) : null}
          </div>
          <ul className="max-h-80 overflow-y-auto">
            {notifications.length === 0 ? (
              <li className="px-3 py-6 text-center text-sm text-slate-500">Keine Benachrichtigungen</li>
            ) : (
              notifications.map((notification) => (
                <li
                  key={notification.id}
                  className={`rounded-md px-3 py-3 text-sm ${
                    notification.read_at ? "text-slate-500" : "bg-brand-50 text-slate-900"
                  }`}
                >
                  <p className="font-bold">
                    {notification.data.title ?? "Benachrichtigung"}
                  </p>
                  {notification.data.message ?? notification.data.body ? (
                    <p className="mt-0.5 text-[13px] text-slate-600">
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
