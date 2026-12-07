import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";
import { Card } from "./card";

export interface StatCardProps extends HTMLAttributes<HTMLDivElement> {
  label: string;
  value: ReactNode;
  trend?: {
    value: string;
    positive?: boolean;
  };
  icon?: ReactNode;
  tone?: "brand" | "emerald" | "amber" | "rose" | "sky";
  subtitle?: string;
}

const iconTones: Record<NonNullable<StatCardProps["tone"]>, string> = {
  brand: "text-brand-500",
  emerald: "text-emerald-500",
  amber: "text-amber-500",
  rose: "text-rose-500",
  sky: "text-sky-500",
};

export function StatCard({
  label,
  value,
  trend,
  icon,
  tone = "brand",
  subtitle,
  className,
  ...props
}: StatCardProps) {
  return (
    <Card className={cn("p-4", className)} {...props}>
      <div className="flex items-start justify-between gap-2">
        <p className="text-[28px] font-bold tabular-nums leading-none tracking-tight text-slate-900">
          {value}
        </p>
        {icon ? <span className={iconTones[tone]}>{icon}</span> : null}
      </div>
      <p className="mt-2 text-sm font-medium text-slate-500">{label}</p>
      {subtitle ? <p className="mt-0.5 text-xs text-slate-400">{subtitle}</p> : null}
      {trend ? (
        <p
          className={cn(
            "mt-2 text-xs font-medium",
            trend.positive === false ? "text-rose-600" : "text-emerald-600",
          )}
        >
          {trend.positive === false ? "▼" : "▲"} {trend.value}
        </p>
      ) : null}
    </Card>
  );
}
