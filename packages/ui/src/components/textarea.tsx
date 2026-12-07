import { forwardRef, type TextareaHTMLAttributes } from "react";
import { cn } from "../lib/utils";
import { fieldBaseClass } from "./input";

export type TextareaProps = TextareaHTMLAttributes<HTMLTextAreaElement> & {
  error?: boolean;
};

export const Textarea = forwardRef<HTMLTextAreaElement, TextareaProps>(
  ({ className, error = false, ...props }, ref) => (
    <textarea
      ref={ref}
      className={cn(
        fieldBaseClass,
        "min-h-28 resize-y px-5 py-3.5",
        error
          ? "border-rose-300 focus:border-rose-400 focus:ring-rose-500/10"
          : "border-slate-200/80",
        className,
      )}
      {...props}
    />
  ),
);

Textarea.displayName = "Textarea";
