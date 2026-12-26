import { forwardRef, type InputHTMLAttributes } from "react";
import { cn } from "../lib/utils";

/** Shared field metrics — keep search, text inputs, and selects aligned */
export const fieldBaseClass =
  "w-full rounded-lg border bg-white text-base leading-normal text-slate-900 outline-none transition-[border-color,box-shadow] duration-150 placeholder:text-slate-400 focus:border-slate-900 focus:ring-2 focus:ring-slate-900 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500 sm:text-[15px]";

export const fieldSizeClass = "h-11 px-3.5 py-2";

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
          ? "border-rose-600 focus:border-rose-600 focus:ring-rose-600"
          : "border-slate-400",
        variant === "search" &&
          "pl-11 pr-4 [&::-webkit-search-cancel-button]:appearance-none [&::-webkit-search-decoration]:appearance-none",
        variant === "auth" && "h-12",
        className,
      )}
      {...props}
    />
  ),
);

Input.displayName = "Input";
