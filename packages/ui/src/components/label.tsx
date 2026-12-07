import { type LabelHTMLAttributes } from "react";
import { cn } from "../lib/utils";

export type LabelProps = LabelHTMLAttributes<HTMLLabelElement> & {
  required?: boolean;
  hint?: string;
  error?: string;
  wrapperClassName?: string;
};

export function Label({
  className,
  wrapperClassName,
  required,
  hint,
  error,
  children,
  ...props
}: LabelProps) {
  return (
    <div className={cn("space-y-2", wrapperClassName)}>
      <label
        className={cn("block text-sm font-medium text-slate-700", className)}
        {...props}
      >
        {children}
        {required ? <span className="ml-0.5 text-rose-500">*</span> : null}
      </label>
      {hint && !error ? (
        <p className="text-xs text-slate-400">{hint}</p>
      ) : null}
      {error ? <p className="text-xs text-rose-600">{error}</p> : null}
    </div>
  );
}
