import { type ReactNode } from "react";
import { cn } from "../lib/utils";
import { LiftBay } from "../workshop/lift-bay";
import { Button } from "./button";

export type EmptyStateProps = {
  icon?: ReactNode;
  title: string;
  description?: string;
  action?: {
    label: string;
    onClick?: () => void;
    href?: string;
  };
  className?: string;
};

export function EmptyState({
  icon,
  title,
  description,
  action,
  className,
}: EmptyStateProps) {
  return (
    <div
      className={cn(
        "flex flex-col items-center justify-center px-6 py-10 text-center",
        className,
      )}
    >
      <div className="relative w-44" aria-hidden>
        <LiftBay number="" />
        {icon ? (
          <span className="absolute inset-x-0 top-[38%] flex justify-center text-slate-400 [&_svg]:size-10">{icon}</span>
        ) : null}
      </div>
      <h3 className="mt-2 text-xl font-extrabold tracking-tight text-slate-900">{title}</h3>
      {description ? (
        <p className="mt-2 max-w-md text-[15px] leading-relaxed text-slate-600">
          {description}
        </p>
      ) : null}
      {action ? (
        <div className="mt-5">
          {action.href ? (
            <a href={action.href}>
              <Button>{action.label}</Button>
            </a>
          ) : (
            <Button onClick={action.onClick}>{action.label}</Button>
          )}
        </div>
      ) : null}
    </div>
  );
}
