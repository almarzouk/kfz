/** Response body the API sends when a demo (read-only) user attempts a write. */
export const DEMO_MODE_MESSAGE = "Demo-Modus: Änderungen sind deaktiviert";

type Listener = (message: string) => void;

const listeners = new Set<Listener>();

export function isDemoModeBody(body: unknown): body is { message?: string; demo_mode: true } {
  return (
    typeof body === "object" &&
    body !== null &&
    "demo_mode" in body &&
    (body as { demo_mode?: unknown }).demo_mode === true
  );
}

export function notifyDemoModeBlocked(message: string = DEMO_MODE_MESSAGE): void {
  listeners.forEach((listener) => listener(message));
}

export function subscribeDemoModeBlocked(listener: Listener): () => void {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
}
