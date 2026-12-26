import { type InputHTMLAttributes, forwardRef } from "react";
import { cn } from "../lib/utils";

export type CheckboxProps = InputHTMLAttributes<HTMLInputElement>;

export const Checkbox = forwardRef<HTMLInputElement, CheckboxProps>(
  ({ className, ...props }, ref) => (
    <input
      ref={ref}
      type="checkbox"
      className={cn(
        "h-[18px] w-[18px] shrink-0 cursor-pointer rounded-sm border-slate-300 bg-white",
        "accent-slate-900 transition-colors duration-150",
        className,
      )}
      {...props}
    />
  ),
);

Checkbox.displayName = "Checkbox";
