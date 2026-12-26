"use client";

import { useRef, useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import {
  useUpdateWorkOrderMedia,
  useUploadWorkOrderMedia,
  useWorkOrderMedia,
  useWorkOrderMediaDownload,
} from "@/lib/work-orders/hooks";
import type { WorkOrderMedia, WorkOrderMediaKind } from "@/lib/work-orders/types";

const kindLabels: Record<WorkOrderMediaKind, string> = {
  finding: "Befund",
  before: "Vorher",
  after: "Nachher",
  damage: "Schaden",
  video: "Video",
};

function formatSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;

  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

type WorkOrderMediaGalleryProps = {
  workOrderId: string;
  initialMedia?: WorkOrderMedia[];
};

export function WorkOrderMediaGallery({
  workOrderId,
  initialMedia,
}: WorkOrderMediaGalleryProps) {
  const fileInputRef = useRef<HTMLInputElement>(null);
  const { data: fetchedMedia = initialMedia ?? [] } = useWorkOrderMedia(workOrderId);
  const media = fetchedMedia.length > 0 ? fetchedMedia : (initialMedia ?? []);
  const uploadMedia = useUploadWorkOrderMedia(workOrderId);
  const updateMedia = useUpdateWorkOrderMedia(workOrderId);
  const downloadMedia = useWorkOrderMediaDownload(workOrderId);
  const [caption, setCaption] = useState("");
  const [shareWithCustomer, setShareWithCustomer] = useState(false);
  const [uploadProgress, setUploadProgress] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  async function handleBatchUpload(files: FileList | null) {
    if (!files || files.length === 0) return;

    setError(null);
    const fileArray = Array.from(files);
    let uploaded = 0;

    for (const file of fileArray) {
      setUploadProgress(`${uploaded + 1}/${fileArray.length}: ${file.name}`);

      try {
        await uploadMedia.mutateAsync({
          file,
          kind: file.type.startsWith("video/") ? "video" : "finding",
          caption: caption.trim() || undefined,
          shareWithCustomer,
        });
        uploaded += 1;
      } catch {
        setError(`Upload fehlgeschlagen bei ${file.name}. Bitte erneut versuchen.`);
        break;
      }
    }

    setUploadProgress(null);
    setCaption("");
    setShareWithCustomer(false);

    if (fileInputRef.current) {
      fileInputRef.current.value = "";
    }
  }

  async function handleDownload(item: WorkOrderMedia) {
    const result = await downloadMedia.mutateAsync(item.id);
    window.open(result.url, "_blank", "noopener,noreferrer");
  }

  async function handleShareToggle(item: WorkOrderMedia) {
    await updateMedia.mutateAsync({
      mediaId: item.id,
      patch: { share_with_customer: !item.share_with_customer },
    });
  }

  return (
    <section className="rounded-xl bg-white p-4">
      <h2 className="font-semibold text-slate-900">Fotos und Videos</h2>
      <p className="mt-1 text-sm text-slate-600">
        Mehrere Bilder auf einmal sind möglich, sie werden vor dem Senden verkleinert.
      </p>

      <div className="mt-4 space-y-3 rounded-lg bg-slate-50 p-4">
        <Input
          aria-label="Bildunterschrift"
          placeholder="Bildunterschrift (optional)"
          value={caption}
          onChange={(event) => setCaption(event.target.value)}
        />
        <label className="flex items-center gap-2 text-sm text-slate-700">
          <input
            type="checkbox"
            checked={shareWithCustomer}
            onChange={(event) => setShareWithCustomer(event.target.checked)}
          />
          Mit Kunde teilen (Portal)
        </label>
        <Input
          ref={fileInputRef}
          type="file"
          aria-label="Fotos oder Videos auswählen"
          accept="image/*,video/mp4,video/quicktime,video/webm"
          multiple
          capture="environment"
          onChange={(event) => handleBatchUpload(event.target.files)}
        />
        {uploadProgress ? <p className="text-sm text-slate-600">{uploadProgress}</p> : null}
        {error ? <p className="text-sm text-red-600">{error}</p> : null}
      </div>

      {media.length === 0 ? (
        <p className="mt-4 text-sm text-slate-500">Noch keine Medien hochgeladen.</p>
      ) : (
        <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
          {media.map((item) => (
            <article
              key={item.id}
              className="rounded-lg border border-slate-200 p-3 text-sm"
            >
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <p className="truncate font-medium text-slate-900">
                    {item.caption || item.original_filename}
                  </p>
                  <p className="text-[13px] text-slate-500">
                    {kindLabels[item.kind]} · {formatSize(item.size_bytes)}
                  </p>
                </div>
                {item.share_with_customer ? (
                  <Badge variant="success">Geteilt</Badge>
                ) : (
                  <Badge variant="secondary">Intern</Badge>
                )}
              </div>
              <div className="mt-3 flex flex-wrap gap-2">
                <Button
                  type="button"
                  size="sm"
                  variant="outline"
                  disabled={downloadMedia.isPending}
                  onClick={() => handleDownload(item)}
                >
                  Ansehen
                </Button>
                <Button
                  type="button"
                  size="sm"
                  variant="ghost"
                  disabled={updateMedia.isPending}
                  onClick={() => handleShareToggle(item)}
                >
                  {item.share_with_customer ? "Teilen aus" : "Teilen"}
                </Button>
              </div>
            </article>
          ))}
        </div>
      )}
    </section>
  );
}
