"use client";

import {
  type HTMLAttributes,
  type ReactNode,
  useEffect,
  useRef,
} from "react";
import { createPortal } from "react-dom";
import { cn } from "../lib/utils";
import { Button } from "./button";

export type DialogProps = {
  open: boolean;
  onClose: () => void;
  title?: string;
  description?: string;
  children: ReactNode;
  footer?: ReactNode;
  size?: "sm" | "md" | "lg";
  className?: string;
};

const sizes = {
  sm: "max-w-md",
  md: "max-w-lg",
  lg: "max-w-2xl",
};

export function Dialog({
  open,
  onClose,
  title,
  description,
  children,
  footer,
  size = "md",
  className,
}: DialogProps) {
  const dialogRef = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) {
      return;
    }

    if (open && !dialog.open) {
      dialog.showModal();
    } else if (!open && dialog.open) {
      dialog.close();
    }
  }, [open]);

  if (typeof document === "undefined") {
    return null;
  }

  return createPortal(
    <dialog
      ref={dialogRef}
      className={cn(
        "fixed inset-0 z-50 m-auto w-[calc(100%-2rem)] max-h-[calc(100dvh-2rem)] rounded-2xl bg-white p-0 text-slate-900 shadow-modal backdrop:bg-slate-950/55",
        "open:animate-[scale-in_0.2s_ease-out]",
        sizes[size],
        className,
      )}
      onClose={onClose}
      onClick={(event) => {
        if (event.target === dialogRef.current) {
          onClose();
        }
      }}
    >
      {(title || description) && (
        <div className="steel px-6 pb-5 pt-5">
          {title ? (
            <h2 className="text-xl font-extrabold tracking-tight text-white">{title}</h2>
          ) : null}
          {description ? (
            <p className="mt-1 text-sm text-slate-300">{description}</p>
          ) : null}
        </div>
      )}
      <div className="px-6 py-5">{children}</div>
      {footer ? (
        <div className="flex items-center justify-end gap-3 border-t border-slate-100 px-6 py-4">
          {footer}
        </div>
      ) : null}
    </dialog>,
    document.body,
  );
}

export function DialogCloseButton({ onClose }: { onClose: () => void }) {
  return (
    <Button variant="outline" onClick={onClose}>
      Abbrechen
    </Button>
  );
}

export function DialogHeader({
  className,
  ...props
}: HTMLAttributes<HTMLDivElement>) {
  return <div className={cn("space-y-1", className)} {...props} />;
}
