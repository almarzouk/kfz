"use client";

import { isSentryDiagnosticEnabled } from "./sentry-options";

export function SentryDiagnosticControl() {
  if (!isSentryDiagnosticEnabled()) {
    return null;
  }

  return (
    <button
      type="button"
      onClick={() => {
        throw new Error("Sentry frontend diagnostic probe — intentional");
      }}
    >
      Trigger Sentry
    </button>
  );
}
