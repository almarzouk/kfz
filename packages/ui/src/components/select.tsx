import { forwardRef, type SelectHTMLAttributes } from "react";
import { cn } from "../lib/utils";
import { fieldBaseClass, fieldSizeClass } from "./input";

export type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & {
  error?: boolean;
};

export const Select = forwardRef<HTMLSelectElement, SelectProps>(
  ({ className, error = false, children, ...props }, ref) => (
    <div className="relative">
      <select
        ref={ref}
        className={cn(
          fieldBaseClass,
          fieldSizeClass,
          "appearance-none pr-12",
          error
            ? "border-rose-300 focus:border-rose-400 focus:ring-rose-500/10"
            : "border-slate-200/80",
          className,
        )}
        {...props}
      >
        {children}
      </select>
      <svg
        className="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth="2"
        aria-hidden
      >
        <path d="M6 9l6 6 6-6" />
      </svg>
    </div>
  ),
);

Select.displayName = "Select";
