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
          "appearance-none pr-10",
          error
            ? "border-rose-600 focus:border-rose-600 focus:ring-rose-600"
            : "border-slate-400",
          className,
        )}
        {...props}
      >
        {children}
      </select>
      <svg
        className="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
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
