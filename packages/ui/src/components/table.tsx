import {
  type HTMLAttributes,
  type ReactNode,
  type ThHTMLAttributes,
  type TdHTMLAttributes,
} from "react";
import { cn } from "../lib/utils";

export function TableContainer({
  className,
  children,
  ...props
}: HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={cn(
        "max-h-[min(70vh,720px)] overflow-auto",
        "[&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar]:w-1.5",
        "[&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-200",
        "[&::-webkit-scrollbar-track]:bg-transparent",
        className,
      )}
      {...props}
    >
      {children}
    </div>
  );
}

export function Table({ className, ...props }: HTMLAttributes<HTMLTableElement>) {
  return (
    <table
      className={cn("w-full min-w-full border-collapse text-left text-sm", className)}
      {...props}
    />
  );
}

export function TableHead({ className, ...props }: HTMLAttributes<HTMLTableSectionElement>) {
  return (
    <thead
      className={cn("sticky top-0 z-20 border-b border-slate-200 bg-slate-50", className)}
      {...props}
    />
  );
}

export function TableBody({ className, ...props }: HTMLAttributes<HTMLTableSectionElement>) {
  return <tbody className={cn("divide-y divide-slate-100", className)} {...props} />;
}

export function TableRow({ className, ...props }: HTMLAttributes<HTMLTableRowElement>) {
  return (
    <tr
      className={cn(
        "odd:bg-white even:bg-slate-100/90 transition-colors duration-100 hover:bg-slate-200/60",
        className,
      )}
      {...props}
    />
  );
}

function SortChevrons({
  direction,
}: {
  direction?: "asc" | "desc" | null;
}) {
  return (
    <span className="inline-flex flex-col gap-px text-slate-300">
      <svg
        className={cn("h-2.5 w-2.5", direction === "asc" && "text-slate-700")}
        viewBox="0 0 24 24"
        fill="currentColor"
        aria-hidden
      >
        <path d="M12 8l-4 4h8l-4-4z" />
      </svg>
      <svg
        className={cn("h-2.5 w-2.5 -mt-1", direction === "desc" && "text-slate-700")}
        viewBox="0 0 24 24"
        fill="currentColor"
        aria-hidden
      >
        <path d="M12 16l-4-4h8l-4-4z" />
      </svg>
    </span>
  );
}

export interface TableHeaderCellProps extends ThHTMLAttributes<HTMLTableCellElement> {
  icon?: ReactNode;
  sortable?: boolean;
  sortDirection?: "asc" | "desc" | null;
}

export function TableHeaderCell({
  className,
  icon,
  children,
  sortable = false,
  sortDirection = null,
  onClick,
  ...props
}: TableHeaderCellProps) {
  return (
    <th
      className={cn(
        "sticky top-0 z-20 whitespace-nowrap bg-slate-50 px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-400",
        sortable && "cursor-pointer select-none hover:text-slate-700",
        className,
      )}
      onClick={sortable ? onClick : undefined}
      {...props}
    >
      <span className="inline-flex items-center gap-1.5">
        {icon ? <span className="text-slate-400">{icon}</span> : null}
        {children}
        {sortable ? <SortChevrons direction={sortDirection} /> : null}
      </span>
    </th>
  );
}

export function TableCell({ className, ...props }: TdHTMLAttributes<HTMLTableCellElement>) {
  return (
    <td
      className={cn(
        "whitespace-nowrap px-4 py-5 text-[13px] text-slate-700",
        className,
      )}
      {...props}
    />
  );
}

export function TableCheckboxCell({ className, ...props }: TdHTMLAttributes<HTMLTableCellElement>) {
  return <td className={cn("w-12 px-4 py-5", className)} {...props} />;
}

/** Primary + secondary stacked cell (e.g. name + email). */
export function TableIdentityCell({
  primary,
  secondary,
  leading,
  className,
}: {
  primary: ReactNode;
  secondary?: ReactNode;
  leading?: ReactNode;
  className?: string;
}) {
  return (
    <span className={cn("flex min-w-0 items-center gap-3", className)}>
      {leading}
      <span className="min-w-0">
        <span className="block truncate text-[13px] font-semibold text-slate-900">
          {primary}
        </span>
        {secondary ? (
          <span className="mt-0.5 block truncate text-xs text-slate-500">
            {secondary}
          </span>
        ) : null}
      </span>
    </span>
  );
}

export type TableTag = {
  label: string;
  tone?: "lavender" | "pink" | "mint" | "sky" | "amber" | "slate";
};

const tagTones: Record<NonNullable<TableTag["tone"]>, string> = {
  lavender: "bg-slate-100 text-slate-700",
  pink: "bg-slate-100 text-slate-700",
  mint: "bg-slate-100 text-slate-700",
  sky: "bg-slate-100 text-slate-700",
  amber: "bg-slate-100 text-slate-700",
  slate: "bg-slate-100 text-slate-600",
};

export function TableTags({
  tags,
  max = 3,
  className,
}: {
  tags: TableTag[];
  max?: number;
  className?: string;
}) {
  const visible = tags.slice(0, max);
  const overflow = tags.length - max;

  return (
    <div className={cn("flex flex-wrap items-center gap-1.5", className)}>
      {visible.map((tag) => (
        <span
          key={tag.label}
          className={cn(
            "inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium",
            tagTones[tag.tone ?? "slate"],
          )}
        >
          {tag.label}
        </span>
      ))}
      {overflow > 0 ? (
        <span className="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">
          +{overflow}
        </span>
      ) : null}
    </div>
  );
}

export type DataTableProps = HTMLAttributes<HTMLDivElement> & {
  title?: string;
  description?: string;
  toolbar?: ReactNode;
  filters?: ReactNode;
  tabs?: ReactNode;
  footer?: ReactNode;
};

export function DataTable({
  title,
  description,
  toolbar,
  filters,
  tabs,
  footer,
  children,
  className,
  ...props
}: DataTableProps) {
  return (
    <div
      className={cn(
        "overflow-hidden rounded-xl border border-slate-200 bg-white",
        className,
      )}
      {...props}
    >
      {title || description || toolbar ? (
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
          <div>
            {title ? (
              <h2 className="text-sm font-semibold text-slate-900">{title}</h2>
            ) : null}
            {description ? (
              <p className="mt-0.5 text-xs text-slate-500">{description}</p>
            ) : null}
          </div>
          {toolbar ? <div className="flex items-center gap-2">{toolbar}</div> : null}
        </div>
      ) : null}

      {tabs ? (
        <div className="border-b border-slate-100 px-4">{tabs}</div>
      ) : null}

      {filters ? (
        <div className="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-3">
          {filters}
        </div>
      ) : null}

      {children}

      {footer ? (
        <div className="border-t border-slate-100 px-4 py-3">{footer}</div>
      ) : null}
    </div>
  );
}
