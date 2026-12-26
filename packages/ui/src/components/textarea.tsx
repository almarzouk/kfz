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
        "min-h-28 resize-y px-3.5 py-3",
        error
          ? "border-rose-600 focus:border-rose-600 focus:ring-rose-600"
          : "border-slate-400",
        className,
      )}
      {...props}
    />
  ),
);

Textarea.displayName = "Textarea";
