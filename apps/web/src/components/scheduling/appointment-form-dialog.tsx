"use client";

import { Badge, Button, Input } from "@werkstattos/ui";
import type { WorkshopResource } from "@/lib/scheduling/types";

export type AppointmentFormState = {
  title: string;
  date: string;
  starts_at: string;
  ends_at: string;
  resource_id: string;
  notes: string;
};

type AppointmentFormDialogProps = {
  open: boolean;
  form: AppointmentFormState;
  resources: WorkshopResource[];
  isPending: boolean;
  onClose: () => void;
  onChange: (form: AppointmentFormState) => void;
  onSubmit: () => void;
};

export function AppointmentFormDialog({
  open,
  form,
  resources,
  isPending,
  onClose,
  onChange,
  onSubmit,
}: AppointmentFormDialogProps) {
  if (!open) {
    return null;
  }

  const selectedResource = resources.find((resource) => resource.id === form.resource_id);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/45 p-4 backdrop-blur-[1px]">
      <div
        className="w-full max-w-lg rounded-xl border border-slate-200 bg-white"
        role="dialog"
        aria-labelledby="appointment-form-title"
      >
        <div className="border-b border-slate-100 px-6 py-4">
          <h2 id="appointment-form-title" className="text-lg font-semibold text-slate-900">
            Neuer Termin
          </h2>
          <p className="mt-1 text-sm text-slate-500">
            {selectedResource ? `Ressource: ${selectedResource.name}` : "Ressource und Zeitfenster wählen."}
          </p>
        </div>

        <div className="space-y-4 px-6 py-5">
          <div>
            <label className="app-label mb-1.5 block">Titel</label>
            <Input
              placeholder="z. B. HU / AU, Ölwechsel"
              value={form.title}
              onChange={(event) => onChange({ ...form, title: event.target.value })}
            />
          </div>

          <div>
            <label className="app-label mb-1.5 block">Ressource</label>
            <select
              className="app-input"
              value={form.resource_id}
              onChange={(event) => onChange({ ...form, resource_id: event.target.value })}
            >
              <option value="">Ressource wählen…</option>
              {resources.map((resource) => (
                <option key={resource.id} value={resource.id}>
                  {resource.name}
                </option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-3 gap-3">
            <div>
              <label className="app-label mb-1.5 block">Datum</label>
              <Input
                type="date"
                value={form.date}
                onChange={(event) => onChange({ ...form, date: event.target.value })}
              />
            </div>
            <div>
              <label className="app-label mb-1.5 block">Von</label>
              <Input
                type="time"
                value={form.starts_at}
                onChange={(event) => onChange({ ...form, starts_at: event.target.value })}
              />
            </div>
            <div>
              <label className="app-label mb-1.5 block">Bis</label>
              <Input
                type="time"
                value={form.ends_at}
                onChange={(event) => onChange({ ...form, ends_at: event.target.value })}
              />
            </div>
          </div>

          <div>
            <label className="app-label mb-1.5 block">Notizen</label>
            <textarea
              className="app-input min-h-[88px] resize-y py-2"
              placeholder="Interne Hinweise zum Termin"
              value={form.notes}
              onChange={(event) => onChange({ ...form, notes: event.target.value })}
            />
          </div>

          <Badge variant="status-termin" shape="rounded">
            Status: geplant
          </Badge>
        </div>

        <div className="flex justify-end gap-2 border-t border-slate-100 px-6 py-4">
          <Button variant="secondary" onClick={onClose}>
            Abbrechen
          </Button>
          <Button
            onClick={onSubmit}
            disabled={isPending || !form.resource_id || !form.title.trim() || !form.date}
          >
            Termin anlegen
          </Button>
        </div>
      </div>
    </div>
  );
}
