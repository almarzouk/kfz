import { type HTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type StatusDotTone = "success" | "warning" | "danger" | "neutral" | "brand";

export interface StatusDotProps extends HTMLAttributes<HTMLSpanElement> {
  tone?: StatusDotTone;
}

const toneStyles: Record<StatusDotTone, { dot: string; text: string }> = {
  success: { dot: "bg-emerald-500", text: "text-emerald-700" },
  warning: { dot: "bg-amber-500", text: "text-amber-700" },
  danger: { dot: "bg-rose-500", text: "text-rose-700" },
  neutral: { dot: "bg-slate-400", text: "text-slate-600" },
  brand: { dot: "bg-brand-500", text: "text-brand-700" },
};

export function StatusDot({ tone = "neutral", className, children, ...props }: StatusDotProps) {
  const styles = toneStyles[tone];

  return (
    <span
      className={cn("inline-flex items-center gap-1.5 text-[13px] font-semibold", styles.text, className)}
      {...props}
    >
      <span className={cn("h-2.5 w-2.5 shrink-0 rounded-[2px]", styles.dot)} />
      {children}
    </span>
  );
}
