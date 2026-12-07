export function FullPageLoader() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
      <div className="flex flex-col items-center gap-4" role="status" aria-live="polite">
        <div className="h-10 w-10 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-500" />
        <p className="text-sm text-slate-500">Wird geladen…</p>
      </div>
    </div>
  );
}
