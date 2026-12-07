import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type BreadcrumbItem = {
  label: string;
  href?: string;
  icon?: ReactNode;
};

export interface BreadcrumbProps extends HTMLAttributes<HTMLElement> {
  items: BreadcrumbItem[];
  renderLink?: (item: BreadcrumbItem, index: number) => ReactNode;
}

function ChevronIcon() {
  return (
    <svg
      className="h-3.5 w-3.5 text-slate-300"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="2"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden
    >
      <path d="M9 18l6-6-6-6" />
    </svg>
  );
}

export function Breadcrumb({ items, renderLink, className, ...props }: BreadcrumbProps) {
  return (
    <nav
      aria-label="Breadcrumb"
      className={cn("flex items-center gap-2 text-sm", className)}
      {...props}
    >
      {items.map((item, index) => {
        const isLast = index === items.length - 1;

        return (
          <span key={`${item.label}-${index}`} className="flex items-center gap-2">
            {index > 0 ? <ChevronIcon /> : null}
            {renderLink && item.href && !isLast ? (
              renderLink(item, index)
            ) : (
              <span
                className={cn(
                  "flex items-center gap-1.5",
                  isLast ? "font-semibold text-slate-900" : "text-slate-400",
                )}
              >
                {item.icon}
                {item.label}
              </span>
            )}
          </span>
        );
      })}
    </nav>
  );
}
