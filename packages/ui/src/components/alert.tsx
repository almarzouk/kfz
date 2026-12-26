import { type HTMLAttributes, type ReactNode } from "react";
import { cn } from "../lib/utils";

export type AlertVariant = "info" | "success" | "warning" | "destructive";

export type AlertProps = HTMLAttributes<HTMLDivElement> & {
  variant?: AlertVariant;
  title?: string;
  icon?: ReactNode;
};

const variants: Record<AlertVariant, string> = {
  info: "bg-sky-100 text-sky-900",
  success: "bg-emerald-100 text-emerald-900",
  warning: "bg-amber-100 text-amber-900",
  destructive: "bg-rose-100 text-rose-900",
};

export function Alert({
  variant = "info",
  title,
  icon,
  children,
  className,
  ...props
}: AlertProps) {
  return (
    <div
      role="alert"
      className={cn(
        "flex gap-3 rounded-xl px-4 py-3.5 text-[15px]",
        variants[variant],
        className,
      )}
      {...props}
    >
      {icon ? <span className="shrink-0">{icon}</span> : null}
      <div className="min-w-0">
        {title ? <p className="font-semibold">{title}</p> : null}
        {children ? (
          <div className={cn(title && "mt-0.5", "leading-relaxed")}>
            {children}
          </div>
        ) : null}
      </div>
    </div>
  );
}
