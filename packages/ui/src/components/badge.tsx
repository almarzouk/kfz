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
  shape?: "pill" | "rounded";
  dot?: boolean;
}

const variants: Record<BadgeVariant, string> = {
  default: "bg-brand-50 text-brand-700",
  secondary: "bg-slate-100 text-slate-700",
  success: "bg-emerald-50 text-emerald-700",
  warning: "bg-amber-50 text-amber-700",
  destructive: "bg-rose-50 text-rose-700",
  info: "bg-sky-50 text-sky-700",
  outline: "border border-slate-200 bg-white text-slate-600",
  pending: "bg-amber-50 text-amber-700",
  draft: "bg-slate-100 text-slate-600",
  paid: "bg-emerald-50 text-emerald-700",
  unpaid: "bg-rose-50 text-rose-700",
  cancelled: "bg-rose-50 text-rose-700",
  "status-anfrage": "bg-slate-100 text-slate-600",
  "status-termin": "bg-sky-50 text-sky-700",
  "status-angenommen": "bg-brand-50 text-brand-700",
  "status-diagnose": "bg-cyan-50 text-cyan-700",
  "status-kva": "bg-amber-50 text-amber-700",
  "status-freigabe": "bg-teal-50 text-teal-700",
  "status-in-arbeit": "bg-amber-50 text-amber-700",
  "status-qs": "bg-pink-50 text-pink-700",
  "status-fertig": "bg-emerald-50 text-emerald-700",
  "status-abgeschlossen": "bg-emerald-50 text-emerald-700",
  "status-storniert": "bg-rose-50 text-rose-700",
};

const dotColors: Record<BadgeVariant, string> = {
  default: "bg-brand-500",
  secondary: "bg-slate-400",
  success: "bg-emerald-500",
  warning: "bg-amber-400",
  destructive: "bg-rose-500",
  info: "bg-sky-500",
  outline: "bg-slate-400",
  pending: "bg-amber-400",
  draft: "bg-slate-400",
  paid: "bg-emerald-500",
  unpaid: "bg-rose-500",
  cancelled: "bg-rose-500",
  "status-anfrage": "bg-slate-400",
  "status-termin": "bg-sky-500",
  "status-angenommen": "bg-brand-500",
  "status-diagnose": "bg-cyan-500",
  "status-kva": "bg-amber-400",
  "status-freigabe": "bg-teal-500",
  "status-in-arbeit": "bg-amber-400",
  "status-qs": "bg-pink-500",
  "status-fertig": "bg-emerald-500",
  "status-abgeschlossen": "bg-emerald-500",
  "status-storniert": "bg-rose-500",
};

export function Badge({
  className,
  variant = "default",
  shape = "pill",
  dot = false,
  children,
  ...props
}: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1.5 text-xs font-medium",
        shape === "pill" ? "rounded-full px-2.5 py-1" : "rounded-md px-2 py-0.5",
        variants[variant],
        className,
      )}
      {...props}
    >
      {dot ? (
        <span
          className={cn("h-1.5 w-1.5 shrink-0 rounded-full", dotColors[variant])}
        />
      ) : null}
      {children}
    </span>
  );
}
