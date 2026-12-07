"use client";

import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type TabItem = {
  id: string;
  label: string;
  count?: number;
  icon?: ReactNode;
};

export type TabsProps = HTMLAttributes<HTMLDivElement> & {
  items: TabItem[];
  activeId: string;
  onChange: (id: string) => void;
  variant?: "segmented" | "underline";
};

export function Tabs({
  items,
  activeId,
  onChange,
  variant = "underline",
  className,
  ...props
}: TabsProps) {
  if (variant === "segmented") {
    return (
      <div
        className={cn(
          "inline-flex items-center gap-0.5 rounded-lg border border-slate-200 bg-slate-50 p-0.5",
          className,
        )}
        role="tablist"
        {...props}
      >
        {items.map((item) => {
          const active = item.id === activeId;

          return (
            <button
              key={item.id}
              type="button"
              role="tab"
              aria-selected={active}
              onClick={() => onChange(item.id)}
              className={cn(
                "inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors",
                active
                  ? "bg-white text-slate-900"
                  : "text-slate-500 hover:text-slate-700",
              )}
            >
              {item.icon}
              {item.label}
              {item.count !== undefined ? (
                <span
                  className={cn(
                    "rounded-full px-1.5 py-0.5 text-[11px] font-semibold",
                    active ? "bg-brand-50 text-brand-700" : "bg-slate-200/80 text-slate-500",
                  )}
                >
                  {item.count}
                </span>
              ) : null}
            </button>
          );
        })}
      </div>
    );
  }

  return (
    <div className={cn("flex items-center gap-1 overflow-x-auto", className)} role="tablist" {...props}>
      {items.map((item) => {
        const active = item.id === activeId;

        return (
          <button
            key={item.id}
            type="button"
            role="tab"
            aria-selected={active}
            onClick={() => onChange(item.id)}
            className={cn(
              "inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition-colors",
              active
                ? "border-brand-500 text-slate-900"
                : "border-transparent text-slate-500 hover:text-slate-800",
            )}
          >
            {item.icon}
            {item.label}
            {item.count !== undefined ? (
              <span
                className={cn(
                  "rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums",
                  active ? "bg-brand-500 text-white" : "bg-slate-100 text-slate-500",
                )}
              >
                {item.count}
              </span>
            ) : null}
          </button>
        );
      })}
    </div>
  );
}
