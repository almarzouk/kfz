"use client";

import { useState, type ReactNode } from "react";
import { Alert, Button, Dialog } from "@werkstattos/ui";
import { ApiError } from "@/lib/api";

export type ConfirmDialogProps = {
  open: boolean;
  title: string;
  description?: string;
  confirmLabel: string;
  tone?: "destructive" | "default";
  children?: ReactNode;
  /** Should throw on failure; the dialog shows the error and stays open. */
  onConfirm: () => Promise<void>;
  onClose: () => void;
  confirmDisabled?: boolean;
};

export function ConfirmDialog({
  open,
  title,
  description,
  confirmLabel,
  tone = "default",
  children,
  onConfirm,
  onClose,
  confirmDisabled = false,
}: ConfirmDialogProps) {
  const [pending, setPending] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function handleConfirm() {
    setPending(true);
    setError(null);

    try {
      await onConfirm();
      onClose();
    } catch (caught) {
      if (caught instanceof ApiError && caught.demoMode) {
        // The global demo notice explains it; close the dialog.
        onClose();
      } else {
        setError(caught instanceof Error ? caught.message : "Aktion fehlgeschlagen.");
      }
    } finally {
      setPending(false);
    }
  }

  function handleClose() {
    if (!pending) {
      setError(null);
      onClose();
    }
  }

  return (
    <Dialog
      open={open}
      onClose={handleClose}
      title={title}
      description={description}
      size="sm"
      footer={
        <>
          <Button variant="outline" onClick={handleClose} disabled={pending}>
            Abbrechen
          </Button>
          <Button
            variant={tone === "destructive" ? "destructive" : "default"}
            onClick={handleConfirm}
            loading={pending}
            disabled={confirmDisabled}
          >
            {confirmLabel}
          </Button>
        </>
      }
    >
      <div className="space-y-4 text-sm text-slate-600">
        {children}
        {error ? <Alert variant="destructive">{error}</Alert> : null}
      </div>
    </Dialog>
  );
}
