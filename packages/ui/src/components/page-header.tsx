import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type PageHeaderProps = HTMLAttributes<HTMLDivElement> & {
  title: string;
  description?: string;
  badge?: ReactNode;
  actions?: ReactNode;
  filters?: ReactNode;
};

export function PageHeader({
  title,
  description,
  badge,
  actions,
  filters,
  className,
  ...props
}: PageHeaderProps) {
  return (
    <div className={cn("flex flex-col gap-4", className)} {...props}>
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">
              {title}
            </h1>
            {badge}
          </div>
          {description ? (
            <p className="mt-1.5 max-w-[68ch] text-[15px] text-slate-600">{description}</p>
          ) : null}
        </div>
        {actions ? (
          <div className="flex flex-wrap items-center gap-2">{actions}</div>
        ) : null}
      </div>
      {filters ? (
        <div className="flex flex-wrap items-center gap-2">{filters}</div>
      ) : null}
    </div>
  );
}
