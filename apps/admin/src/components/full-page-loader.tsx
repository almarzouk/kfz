export function FullPageLoader() {
  return (
    <div className="concrete flex min-h-screen items-center justify-center">
      <p role="status" aria-live="polite" className="text-base font-semibold text-slate-700">
        Wird geladen…
      </p>
    </div>
  );
}
