"use client";

import { useRef, useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import {
  useCreateWorkOrderTask,
  useDeleteWorkOrderTask,
  useToggleWorkOrderTask,
  useWorkOrderTasks,
} from "@/lib/work-orders/hooks";
import type { WorkOrderTask } from "@/lib/work-orders/types";

type WorkOrderTasksProps = {
  workOrderId: string;
  initialTasks?: WorkOrderTask[];
};

export function WorkOrderTasks({ workOrderId, initialTasks }: WorkOrderTasksProps) {
  const { data: fetchedTasks = initialTasks ?? [] } = useWorkOrderTasks(workOrderId);
  const tasks = fetchedTasks.length > 0 ? fetchedTasks : (initialTasks ?? []);
  const createTask = useCreateWorkOrderTask(workOrderId);
  const toggleTask = useToggleWorkOrderTask(workOrderId);
  const deleteTask = useDeleteWorkOrderTask(workOrderId);
  const [title, setTitle] = useState("");

  async function handleCreate(event: React.FormEvent) {
    event.preventDefault();
    if (!title.trim()) return;

    await createTask.mutateAsync(title.trim());
    setTitle("");
  }

  const doneCount = tasks.filter((task) => task.is_done).length;

  return (
    <section className="rounded-xl border border-slate-200 bg-white p-4">
      <div className="flex items-center justify-between gap-3">
        <h2 className="font-semibold text-slate-900">Checkliste</h2>
        <p className="text-sm text-slate-500">
          {doneCount}/{tasks.length} erledigt
        </p>
      </div>

      <form className="mt-3 flex gap-2" onSubmit={handleCreate}>
        <Input
          placeholder="Neue Aufgabe…"
          value={title}
          onChange={(event) => setTitle(event.target.value)}
        />
        <Button type="submit" size="sm" disabled={createTask.isPending}>
          Hinzufügen
        </Button>
      </form>

      {tasks.length === 0 ? (
        <p className="mt-4 text-sm text-slate-500">Noch keine Aufgaben.</p>
      ) : (
        <ul className="mt-4 space-y-2">
          {tasks.map((task) => (
            <li
              key={task.id}
              className="flex items-start gap-3 rounded-lg border border-slate-200 px-3 py-2"
            >
              <input
                type="checkbox"
                className="mt-1 h-4 w-4"
                checked={task.is_done}
                disabled={toggleTask.isPending}
                onChange={() => toggleTask.mutate({ taskId: task.id })}
              />
              <div className="min-w-0 flex-1">
                <p className={task.is_done ? "text-slate-500 line-through" : "text-slate-900"}>
                  {task.title}
                </p>
                {task.source === "qc_template" ? (
                  <Badge variant="secondary" className="mt-1">
                    QC-Vorlage
                  </Badge>
                ) : null}
              </div>
              {task.source !== "qc_template" ? (
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  disabled={deleteTask.isPending}
                  onClick={() => deleteTask.mutate(task.id)}
                >
                  ×
                </Button>
              ) : null}
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
