"use client";

import { Info, Signal, Wifi } from "lucide-react";
import type { DemoSms } from "@/lib/demo/api";

/** Phone-style rendering of a demo SMS: sender, masked recipient, text bubble. */
export function DemoSmsPhone({ sms }: { sms: DemoSms }) {
  const time = new Intl.DateTimeFormat("de-DE", { hour: "2-digit", minute: "2-digit" }).format(new Date());

  return (
    <div className="space-y-4">
      <div className="mx-auto w-full max-w-[300px] rounded-[2.5rem] border-[10px] border-slate-900 bg-slate-900 shadow-xl">
        <div className="overflow-hidden rounded-[1.8rem] bg-slate-50">
          <div className="flex items-center justify-between px-5 pb-1 pt-2.5 text-[11px] font-semibold text-slate-900">
            <span>{time}</span>
            <span className="h-4 w-16 rounded-full bg-slate-900" aria-hidden />
            <span className="flex items-center gap-1" aria-hidden>
              <Signal className="h-3 w-3" />
              <Wifi className="h-3 w-3" />
            </span>
          </div>

          <div className="border-b border-slate-200 bg-white/80 px-4 pb-3 pt-2 text-center">
            <div className="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-brand-500 text-sm font-semibold text-white">
              {sms.sender.slice(0, 1).toUpperCase()}
            </div>
            <p className="mt-1.5 text-sm font-semibold text-slate-900">{sms.sender}</p>
            <p className="text-[11px] text-slate-500">
              an <span className="font-mono tracking-wide">{sms.to}</span>
            </p>
          </div>

          <div className="min-h-[220px] space-y-2 px-3 py-4">
            <p className="text-center text-[10px] font-medium uppercase tracking-wide text-slate-400">
              SMS · Heute {time}
            </p>
            <div className="max-w-[85%] whitespace-pre-wrap break-words rounded-2xl rounded-bl-md bg-slate-200/80 px-3.5 py-2.5 text-[13px] leading-snug text-slate-900">
              {sms.text}
            </div>
            <p className="pl-1 text-[10px] text-slate-400">
              {sms.characters} Zeichen · {sms.segments} {sms.segments === 1 ? "SMS" : "SMS-Teile"}
            </p>
          </div>

          <div className="flex justify-center pb-2 pt-1">
            <span className="h-1 w-24 rounded-full bg-slate-900/80" aria-hidden />
          </div>
        </div>
      </div>

      <p
        role="status"
        className="flex items-start gap-2 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-sm text-sky-900"
      >
        <Info className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
        <span>
          <span className="font-semibold">Demo – SMS wurde nicht wirklich versendet.</span>{" "}
          Text und Daten stammen aus der Beispielwerkstatt, die Nummer ist maskiert.
        </span>
      </p>
    </div>
  );
}
