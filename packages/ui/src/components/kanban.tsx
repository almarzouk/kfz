import { forwardRef, type HTMLAttributes } from "react";
import { cn } from "../lib/utils";

export function KanbanBoard({
  className,
  children,
  ...props
}: HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={cn(
        "flex gap-3 overflow-x-auto pb-1",
        "[&::-webkit-scrollbar]:h-1.5",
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

export type KanbanColumnProps = HTMLAttributes<HTMLDivElement>;

export function KanbanColumn({
  className,
  children,
  ...props
}: KanbanColumnProps) {
  return (
    <div className={cn("flex w-[280px] shrink-0 flex-col", className)} {...props}>
      {children}
    </div>
  );
}

export type KanbanColumnHeaderProps = HTMLAttributes<HTMLDivElement> & {
  title: string;
  count: number;
  accentClassName?: string;
};

export function KanbanColumnHeader({
  title,
  count,
  accentClassName = "bg-slate-400",
  className,
  ...props
}: KanbanColumnHeaderProps) {
  return (
    <div className={cn("mb-2 flex items-center gap-2 px-1", className)} {...props}>
      <span className={cn("h-2 w-2 shrink-0 rounded-full", accentClassName)} />
      <span className="min-w-0 truncate text-[13px] font-semibold text-slate-800" title={title}>
        {title}
      </span>
      <span className="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 px-1.5 text-[11px] font-semibold tabular-nums text-slate-500">
        {count}
      </span>
    </div>
  );
}

export type KanbanColumnBodyProps = HTMLAttributes<HTMLDivElement> & {
  isOver?: boolean;
};

export const KanbanColumnBody = forwardRef<HTMLDivElement, KanbanColumnBodyProps>(
  ({ className, isOver = false, children, ...props }, ref) => (
    <div
      ref={ref}
      className={cn(
        "flex min-h-[440px] flex-1 flex-col gap-2.5 overflow-y-auto rounded-xl border p-3 transition-colors",
        isOver
          ? "border-brand-300 bg-brand-50"
          : "border-slate-200 bg-slate-50",
        className,
      )}
      {...props}
    >
      {children}
    </div>
  ),
);

KanbanColumnBody.displayName = "KanbanColumnBody";

export type KanbanCardProps = HTMLAttributes<HTMLDivElement> & {
  isDragging?: boolean;
};

export const KanbanCard = forwardRef<HTMLDivElement, KanbanCardProps>(
  ({ className, isDragging = false, children, ...props }, ref) => (
    <div
      ref={ref}
      className={cn(
        "group relative overflow-hidden rounded-xl border border-slate-200 bg-white p-4 transition-colors",
        "hover:border-slate-300",
        isDragging && "opacity-50",
        className,
      )}
      {...props}
    >
      {children}
    </div>
  ),
);

KanbanCard.displayName = "KanbanCard";

export function KanbanEmptyColumn({ label = "Keine Aufträge" }: { label?: string }) {
  return (
    <div className="flex flex-1 items-center justify-center rounded-lg border border-dashed border-slate-200 px-3 py-8">
      <p className="text-center text-xs text-slate-400">{label}</p>
    </div>
  );
}

export function KanbanDragOverlay({
  className,
  children,
  ...props
}: HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={cn(
        "w-[280px] rounded-xl border border-slate-200 bg-white p-3.5",
        className,
      )}
      {...props}
    >
      {children}
    </div>
  );
}

export function KanbanCardSkeleton() {
  return (
    <div className="animate-pulse rounded-xl border border-slate-200 bg-white p-3.5">
      <div className="h-3.5 w-28 rounded bg-slate-200/80" />
      <div className="mt-3 h-4 w-36 rounded bg-slate-200/80" />
      <div className="mt-2 h-3 w-24 rounded bg-slate-200/60" />
      <div className="mt-4 flex items-center gap-2.5 border-t border-slate-100 pt-3">
        <div className="h-7 w-7 rounded-full bg-slate-200/80" />
        <div className="h-3 w-32 rounded bg-slate-200/60" />
      </div>
    </div>
  );
}
