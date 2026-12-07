import { type ButtonHTMLAttributes, forwardRef } from "react";
import { cn } from "../lib/utils";

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?:
    | "default"
    | "secondary"
    | "outline"
    | "ghost"
    | "destructive"
    | "success"
    | "warning";
  size?: "sm" | "md" | "lg" | "icon";
  shape?: "default" | "pill";
  loading?: boolean;
}

const base =
  "inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap font-medium transition-colors duration-150 disabled:pointer-events-none disabled:opacity-50";

const variants: Record<NonNullable<ButtonProps["variant"]>, string> = {
  default: "border border-brand-500 bg-brand-500 text-white hover:border-brand-600 hover:bg-brand-600",
  secondary: "border border-slate-200 bg-white text-slate-700 hover:bg-slate-50",
  outline: "border border-slate-200 bg-white text-slate-700 hover:bg-slate-50",
  ghost: "border border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900",
  destructive: "border border-rose-500 bg-rose-500 text-white hover:bg-rose-600",
  success: "border border-emerald-500 bg-emerald-500 text-white hover:bg-emerald-600",
  warning: "border border-amber-500 bg-amber-500 text-white hover:bg-amber-600",
};

const sizes: Record<NonNullable<ButtonProps["size"]>, string> = {
  sm: "h-9 px-3.5 text-sm",
  md: "h-10 px-4 text-sm",
  lg: "h-11 px-5 text-sm",
  icon: "h-10 w-10",
};

const shapes: Record<NonNullable<ButtonProps["shape"]>, string> = {
  default: "rounded-lg",
  pill: "rounded-full",
};

function Spinner() {
  return (
    <svg
      className="h-4 w-4 animate-spin"
      viewBox="0 0 24 24"
      fill="none"
      aria-hidden
    >
      <circle
        className="opacity-25"
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        strokeWidth="4"
      />
      <path
        className="opacity-75"
        fill="currentColor"
        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
      />
    </svg>
  );
}

export const Button = forwardRef<HTMLButtonElement, ButtonProps>(
  (
    {
      className,
      variant = "default",
      size = "md",
      shape = "default",
      loading = false,
      disabled,
      children,
      ...props
    },
    ref,
  ) => {
    return (
      <button
        ref={ref}
        className={cn(base, variants[variant], sizes[size], shapes[shape], className)}
        disabled={disabled || loading}
        {...props}
      >
        {loading ? <Spinner /> : null}
        {children}
      </button>
    );
  },
);

Button.displayName = "Button";
