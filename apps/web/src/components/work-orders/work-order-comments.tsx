"use client";

import { useRef, useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import {
  useCreateWorkOrderComment,
  useWorkOrderComments,
} from "@/lib/work-orders/hooks";
import type { WorkOrderComment } from "@/lib/work-orders/types";

function formatWhen(value?: string | null): string {
  if (!value) return "—";

  return new Intl.DateTimeFormat("de-DE", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
}

type WorkOrderCommentsProps = {
  workOrderId: string;
  initialComments?: WorkOrderComment[];
};

export function WorkOrderComments({ workOrderId, initialComments }: WorkOrderCommentsProps) {
  const { data: fetchedComments = initialComments ?? [] } = useWorkOrderComments(workOrderId);
  const comments = fetchedComments.length > 0 ? fetchedComments : (initialComments ?? []);
  const createComment = useCreateWorkOrderComment(workOrderId);
  const [body, setBody] = useState("");
  const textareaRef = useRef<HTMLTextAreaElement>(null);

  async function handleSubmit(event: React.FormEvent) {
    event.preventDefault();
    if (!body.trim()) return;

    await createComment.mutateAsync(body.trim());
    setBody("");
    textareaRef.current?.focus();
  }

  return (
    <section className="rounded-xl border border-slate-200 bg-white p-4">
      <h2 className="font-semibold text-slate-900">Interne Kommentare</h2>
      <p className="mt-1 text-sm text-slate-600">Nur für das Werkstatt-Team sichtbar.</p>

      <form className="mt-4 space-y-2" onSubmit={handleSubmit}>
        <textarea
          ref={textareaRef}
          className="min-h-24 w-full rounded-md border border-slate-200 px-3 py-2 text-sm"
          placeholder="Notiz hinzufügen…"
          value={body}
          onChange={(event) => setBody(event.target.value)}
        />
        <Button type="submit" size="sm" disabled={createComment.isPending}>
          Kommentieren
        </Button>
      </form>

      {comments.length === 0 ? (
        <p className="mt-4 text-sm text-slate-500">Noch keine Kommentare.</p>
      ) : (
        <ul className="mt-4 space-y-3">
          {comments.map((comment) => (
            <li key={comment.id} className="rounded-lg border border-slate-200 px-3 py-2 text-sm">
              <p className="whitespace-pre-wrap text-slate-900">{comment.body}</p>
              <p className="mt-1 text-xs text-slate-500">
                {comment.author_name ?? "Team"} · {formatWhen(comment.created_at)}
              </p>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
