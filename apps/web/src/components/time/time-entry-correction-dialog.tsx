"use client";

import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { Button, Dialog, Input, Label } from "@werkstattos/ui";
import { useCorrectTimeEntry } from "@/lib/time/hooks";
import type { TimeEntry } from "@/lib/time/types";

type CorrectionForm = {
  started_at: string;
  ended_at: string;
  adjustment_note: string;
};

function toLocalInputValue(iso: string | null | undefined): string {
  if (!iso) {
    return "";
  }

  const date = new Date(iso);
  const offset = date.getTimezoneOffset();
  const local = new Date(date.getTime() - offset * 60_000);

  return local.toISOString().slice(0, 16);
}

type TimeEntryCorrectionDialogProps = {
  entry: TimeEntry | null;
  onClose: () => void;
};

export function TimeEntryCorrectionDialog({ entry, onClose }: TimeEntryCorrectionDialogProps) {
  const correctEntry = useCorrectTimeEntry();
  const form = useForm<CorrectionForm>({
    defaultValues: {
      started_at: "",
      ended_at: "",
      adjustment_note: "",
    },
  });

  useEffect(() => {
    if (!entry) {
      return;
    }

    form.reset({
      started_at: toLocalInputValue(entry.started_at),
      ended_at: toLocalInputValue(entry.ended_at),
      adjustment_note: "",
    });
  }, [entry, form]);

  async function onSubmit(values: CorrectionForm) {
    if (!entry) {
      return;
    }

    await correctEntry.mutateAsync({
      id: entry.id,
      input: {
        started_at: new Date(values.started_at).toISOString(),
        ended_at: values.ended_at ? new Date(values.ended_at).toISOString() : null,
        adjustment_note: values.adjustment_note.trim(),
      },
    });

    onClose();
  }

  return (
    <Dialog
      open={Boolean(entry)}
      onClose={onClose}
      title="Zeiteintrag korrigieren"
      description="Der Original-Eintrag bleibt erhalten. Es wird ein neuer korrigierter Eintrag angelegt."
      size="lg"
      footer={
        <>
          <Button variant="outline" onClick={onClose}>
            Abbrechen
          </Button>
          <Button
            disabled={correctEntry.isPending}
            loading={correctEntry.isPending}
            onClick={() => void form.handleSubmit(onSubmit)()}
          >
            Korrektur speichern
          </Button>
        </>
      }
    >
      <form className="grid grid-cols-1 gap-4 sm:grid-cols-2" onSubmit={form.handleSubmit(onSubmit)}>
        <Label htmlFor="started_at" required>
          Start
          <Input id="started_at" type="datetime-local" {...form.register("started_at", { required: true })} />
        </Label>
        <Label htmlFor="ended_at">
          Ende
          <Input id="ended_at" type="datetime-local" {...form.register("ended_at")} />
        </Label>
        <Label htmlFor="adjustment_note" className="sm:col-span-2" required>
          Begründung
          <Input
            id="adjustment_note"
            placeholder="Warum wird dieser Eintrag korrigiert?"
            {...form.register("adjustment_note", { required: true })}
          />
        </Label>
      </form>
      {correctEntry.error ? (
        <p className="mt-3 text-sm text-rose-600">{correctEntry.error.message}</p>
      ) : null}
    </Dialog>
  );
}
