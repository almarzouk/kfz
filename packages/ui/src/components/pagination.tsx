"use client";

import { useEffect, useRef, useState, type HTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type TablePaginationProps = HTMLAttributes<HTMLDivElement> & {
  page: number;
  perPage: number;
  total: number;
  perPageOptions?: number[];
  onPageChange?: (page: number) => void;
  onPerPageChange?: (perPage: number) => void;
};

export function TablePagination({
  page,
  perPage,
  total,
  perPageOptions = [10, 25, 50, 100],
  onPageChange,
  onPerPageChange,
  className,
  ...props
}: TablePaginationProps) {
  const [perPageOpen, setPerPageOpen] = useState(false);
  const popoverRef = useRef<HTMLDivElement>(null);
  const totalPages = Math.max(1, Math.ceil(total / perPage));
  const rangeStart = total === 0 ? 0 : (page - 1) * perPage + 1;
  const rangeEnd = Math.min(page * perPage, total);

  useEffect(() => {
    function handleClick(event: MouseEvent) {
      if (popoverRef.current && !popoverRef.current.contains(event.target as Node)) {
        setPerPageOpen(false);
      }
    }

    document.addEventListener("mousedown", handleClick);

    return () => document.removeEventListener("mousedown", handleClick);
  }, []);

  return (
    <div
      className={cn("flex items-center justify-end gap-4 text-[13px] text-slate-500", className)}
      {...props}
    >
      <div className="relative" ref={popoverRef}>
        <button
          type="button"
          onClick={() => setPerPageOpen((open) => !open)}
          className="inline-flex items-center gap-2 rounded-lg border border-slate-200/80 bg-white px-3 py-1.5 text-[13px] font-medium text-slate-700 transition-colors hover:bg-slate-50"
        >
          {perPage} pro Seite
          <svg
            className="h-3.5 w-3.5 text-slate-400"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            aria-hidden
          >
            <path d="M6 9l6 6 6-6" />
          </svg>
        </button>

        {perPageOpen ? (
          <div className="absolute bottom-full right-0 z-20 mb-2 min-w-[160px] rounded-xl border border-slate-200 bg-white p-1.5">
            {perPageOptions.map((option) => {
              const selected = option === perPage;

              return (
                <button
                  key={option}
                  type="button"
                  onClick={() => {
                    onPerPageChange?.(option);
                    setPerPageOpen(false);
                  }}
                  className={cn(
                    "flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] transition-colors",
                    selected
                      ? "bg-brand-50 text-brand-700"
                      : "text-slate-700 hover:bg-slate-50",
                  )}
                >
                  <span
                    className={cn(
                      "flex h-4 w-4 items-center justify-center rounded border",
                      selected
                        ? "border-brand-500 bg-brand-500 text-white"
                        : "border-slate-300 bg-white",
                    )}
                  >
                    {selected ? (
                      <svg className="h-2.5 w-2.5" viewBox="0 0 12 12" fill="none" aria-hidden>
                        <path d="M2.5 6l2.5 2.5 5-5" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" />
                      </svg>
                    ) : null}
                  </span>
                  {option} pro Seite
                </button>
              );
            })}
          </div>
        ) : null}
      </div>

      <span className="tabular-nums">
        {rangeStart}–{rangeEnd} von {total.toLocaleString("de-DE")}
      </span>

      <div className="flex items-center gap-1">
        <button
          type="button"
          disabled={page <= 1}
          onClick={() => onPageChange?.(page - 1)}
          className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 disabled:opacity-40"
          aria-label="Zurück"
        >
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
            <path d="M15 18l-6-6 6-6" />
          </svg>
        </button>
        <button
          type="button"
          disabled={page >= totalPages}
          onClick={() => onPageChange?.(page + 1)}
          className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 disabled:opacity-40"
          aria-label="Weiter"
        >
          <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden>
            <path d="M9 18l6-6-6-6" />
          </svg>
        </button>
      </div>
    </div>
  );
}

/** @deprecated Use TablePagination for data tables */
export type PaginationProps = HTMLAttributes<HTMLDivElement> & {
  page: number;
  totalPages: number;
  onPageChange?: (page: number) => void;
  label?: string;
};

export function Pagination({
  page,
  totalPages,
  onPageChange,
  label,
  className,
  ...props
}: PaginationProps) {
  return (
    <TablePagination
      page={page}
      perPage={25}
      total={totalPages * 25}
      onPageChange={onPageChange}
      className={className}
      aria-label={label}
      {...props}
    />
  );
}
