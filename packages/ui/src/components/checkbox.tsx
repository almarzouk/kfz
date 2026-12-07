import { type InputHTMLAttributes, forwardRef } from "react";
import { cn } from "../lib/utils";

export type CheckboxProps = InputHTMLAttributes<HTMLInputElement>;

export const Checkbox = forwardRef<HTMLInputElement, CheckboxProps>(
  ({ className, ...props }, ref) => (
    <input
      ref={ref}
      type="checkbox"
      className={cn(
        "h-4 w-4 shrink-0 cursor-pointer rounded-[4px] border-slate-300 bg-white",
        "accent-brand-500 transition-colors duration-150",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/20",
        className,
      )}
      {...props}
    />
  ),
);

Checkbox.displayName = "Checkbox";
