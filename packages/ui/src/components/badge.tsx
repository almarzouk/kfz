import { type HTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type BadgeVariant =
  | "default"
  | "secondary"
  | "success"
  | "warning"
  | "destructive"
  | "info"
  | "outline"
  | "pending"
  | "draft"
  | "paid"
  | "unpaid"
  | "cancelled"
  | "status-anfrage"
  | "status-termin"
  | "status-angenommen"
  | "status-diagnose"
  | "status-kva"
  | "status-freigabe"
  | "status-in-arbeit"
  | "status-qs"
  | "status-fertig"
  | "status-abgeschlossen"
  | "status-storniert";

export interface BadgeProps extends HTMLAttributes<HTMLSpanElement> {
  variant?: BadgeVariant;
  dot?: boolean;
}

/** The colour says where the order stands: not here, in the hall, waiting for the customer, ready. */
const expected = "bg-sky-50 text-sky-700";
const inside = "bg-brand-100 text-brand-800";
const waiting = "bg-amber-100 text-amber-800";
const ready = "bg-emerald-100 text-emerald-800";
const quiet = "bg-slate-100 text-slate-700";
const stopped = "bg-rose-50 text-rose-700";

const variants: Record<BadgeVariant, string> = {
  default: inside,
  secondary: quiet,
  success: ready,
  warning: waiting,
  destructive: stopped,
  info: expected,
  outline: "bg-white text-slate-700 ring-1 ring-inset ring-slate-300",
  pending: waiting,
  draft: quiet,
  paid: ready,
  unpaid: stopped,
  cancelled: stopped,
  "status-anfrage": expected,
  "status-termin": expected,
  "status-angenommen": inside,
  "status-diagnose": inside,
  "status-kva": waiting,
  "status-freigabe": inside,
  "status-in-arbeit": inside,
  "status-qs": inside,
  "status-fertig": ready,
  "status-abgeschlossen": quiet,
  "status-storniert": stopped,
};

const dots: Record<string, string> = {
  [expected]: "bg-sky-500",
  [inside]: "bg-brand-500",
  [waiting]: "bg-amber-400",
  [ready]: "bg-emerald-500",
  [stopped]: "bg-rose-500",
};

export function Badge({
  className,
  variant = "default",
  dot = false,
  children,
  ...props
}: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1.5 whitespace-nowrap rounded-sm px-2 py-1 text-[13px] font-semibold leading-none",
        variants[variant],
        className,
      )}
      {...props}
    >
      {dot ? (
        <span
          className={cn("h-2 w-2 shrink-0 rounded-[1px]", dots[variants[variant]] ?? "bg-slate-400")}
        />
      ) : null}
      {children}
    </span>
  );
}
