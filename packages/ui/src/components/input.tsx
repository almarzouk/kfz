import { forwardRef, type InputHTMLAttributes } from "react";
import { cn } from "../lib/utils";

/** Shared field metrics — keep search, text inputs, and selects aligned */
export const fieldBaseClass =
  "w-full rounded-xl border bg-white text-sm leading-normal text-slate-900 outline-none transition-all duration-200 placeholder:text-slate-400 focus:border-brand-400 focus:ring-4 focus:ring-brand-500/10 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:opacity-60";

export const fieldSizeClass = "h-12 px-5 py-3";

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  variant?: "default" | "auth" | "search";
  error?: boolean;
}

export const Input = forwardRef<HTMLInputElement, InputProps>(
  ({ className, type = "text", variant = "default", error = false, ...props }, ref) => (
    <input
      ref={ref}
      type={type}
      className={cn(
        fieldBaseClass,
        fieldSizeClass,
        error
          ? "border-rose-300 focus:border-rose-400 focus:ring-rose-500/10"
          : "border-slate-200/80",
        variant === "search" &&
          "rounded-2xl pl-[3.25rem] pr-5 [&::-webkit-search-cancel-button]:appearance-none [&::-webkit-search-decoration]:appearance-none",
        variant === "auth" && "h-[52px] text-[15px]",
        className,
      )}
      {...props}
    />
  ),
);

Input.displayName = "Input";
