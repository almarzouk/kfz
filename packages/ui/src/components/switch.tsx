import { forwardRef, type InputHTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type SwitchProps = Omit<InputHTMLAttributes<HTMLInputElement>, "type" | "size"> & {
  label?: string;
};

export const Switch = forwardRef<HTMLInputElement, SwitchProps>(
  ({ className, label, id, ...props }, ref) => (
    <label
      htmlFor={id}
      className={cn("inline-flex cursor-pointer items-center gap-3", className)}
    >
      <span className="relative inline-flex h-6 w-11 shrink-0">
        <input
          ref={ref}
          id={id}
          type="checkbox"
          role="switch"
          className="peer sr-only"
          {...props}
        />
        <span className="absolute inset-0 rounded-md bg-slate-400 transition-colors duration-200 peer-checked:bg-brand-500 peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-slate-900" />
        <span className="absolute left-0.5 top-0.5 h-5 w-5 rounded-sm bg-white transition-transform duration-200 peer-checked:translate-x-5" />
      </span>
      {label ? <span className="text-sm font-medium text-slate-700">{label}</span> : null}
    </label>
  ),
);

Switch.displayName = "Switch";
