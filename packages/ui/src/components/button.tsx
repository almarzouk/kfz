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
  "inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap font-bold transition-[background-color,box-shadow,color] duration-150 disabled:pointer-events-none disabled:opacity-50";

const variants: Record<NonNullable<ButtonProps["variant"]>, string> = {
  default: "bg-brand-500 text-slate-900 hover:bg-brand-400",
  secondary: "bg-slate-200 text-slate-900 hover:bg-slate-300",
  outline: "bg-white text-slate-900 ring-[1.5px] ring-inset ring-slate-300 hover:ring-slate-900",
  ghost: "text-slate-700 hover:bg-slate-900/8 hover:text-slate-900",
  destructive: "bg-rose-600 text-white hover:bg-rose-700",
  success: "bg-emerald-600 text-white hover:bg-emerald-700",
  warning: "bg-amber-400 text-slate-900 hover:bg-amber-300",
};

const sizes: Record<NonNullable<ButtonProps["size"]>, string> = {
  sm: "h-9 px-3 text-sm",
  md: "h-10 px-4 text-sm",
  lg: "h-12 px-6 text-base",
  icon: "h-10 w-10",
};

const shapes: Record<NonNullable<ButtonProps["shape"]>, string> = {
  default: "rounded-lg",
  pill: "rounded-lg",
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
