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
        className={cn("block text-sm font-semibold text-slate-800", className)}
        {...props}
      >
        {children}
        {required ? <span className="ml-0.5 text-rose-600">*</span> : null}
      </label>
      {hint && !error ? (
        <p className="text-[13px] text-slate-500">{hint}</p>
      ) : null}
      {error ? <p className="text-[13px] font-medium text-rose-600">{error}</p> : null}
    </div>
  );
}
