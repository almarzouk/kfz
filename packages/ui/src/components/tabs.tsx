"use client";

import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type TabItem = {
  id: string;
  label: string;
  count?: number;
  icon?: ReactNode;
};

export type TabsProps = Omit<HTMLAttributes<HTMLDivElement>, "onChange"> & {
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
          "inline-flex max-w-full items-center gap-0.5 overflow-x-auto rounded-xl bg-white p-[3px]",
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
                "inline-flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-semibold transition-colors",
                active
                  ? "bg-slate-800 text-white"
                  : "text-slate-600 hover:bg-slate-100 hover:text-slate-900",
              )}
            >
              {item.icon}
              {item.label}
              {item.count !== undefined ? (
                <span
                  className={cn(
                    "rounded-sm px-1.5 py-0.5 text-xs font-semibold tabular-nums",
                    active ? "bg-white/18 text-white" : "bg-slate-100 text-slate-600",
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
    <div className={cn("flex items-center gap-1 overflow-x-auto border-b-2 border-slate-300", className)} role="tablist" {...props}>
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
              "-mb-0.5 inline-flex min-h-11 shrink-0 items-center gap-2 border-b-4 px-3 pb-2 pt-3 text-[15px] font-semibold transition-colors focus-visible:-outline-offset-2",
              active
                ? "border-brand-500 text-slate-900"
                : "border-transparent text-slate-600 hover:border-slate-400 hover:text-slate-900",
            )}
          >
            {item.icon}
            {item.label}
            {item.count !== undefined ? (
              <span
                className={cn(
                  "rounded-sm px-1.5 py-0.5 text-xs font-semibold tabular-nums",
                  active ? "bg-slate-800 text-white" : "bg-slate-200 text-slate-700",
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
