const TOKEN_KEY = "werkstattos.kiosk.token";
const STATION_KEY = "werkstattos.kiosk.station";
const COMPANY_KEY = "werkstattos.kiosk.company";
const QUEUE_KEY = "werkstattos.kiosk.queue";

export function getKioskToken(): string | null {
  if (typeof window === "undefined") {
    return null;
  }

  return window.localStorage.getItem(TOKEN_KEY);
}

export function setKioskSession(input: {
  token: string;
  stationName: string;
  companyName?: string | null;
}): void {
  window.localStorage.setItem(TOKEN_KEY, input.token);
  window.localStorage.setItem(STATION_KEY, input.stationName);
  window.localStorage.setItem(COMPANY_KEY, input.companyName ?? "");
}

export function clearKioskSession(): void {
  window.localStorage.removeItem(TOKEN_KEY);
  window.localStorage.removeItem(STATION_KEY);
  window.localStorage.removeItem(COMPANY_KEY);
}

export function getKioskStationName(): string | null {
  if (typeof window === "undefined") {
    return null;
  }

  return window.localStorage.getItem(STATION_KEY);
}

export function getKioskCompanyName(): string | null {
  if (typeof window === "undefined") {
    return null;
  }

  return window.localStorage.getItem(COMPANY_KEY);
}

export function readOfflineQueue(): import("@/lib/kiosk/types").QueuedKioskEvent[] {
  if (typeof window === "undefined") {
    return [];
  }

  try {
    const raw = window.localStorage.getItem(QUEUE_KEY);

    return raw ? (JSON.parse(raw) as import("@/lib/kiosk/types").QueuedKioskEvent[]) : [];
  } catch {
    return [];
  }
}

export function writeOfflineQueue(events: import("@/lib/kiosk/types").QueuedKioskEvent[]): void {
  window.localStorage.setItem(QUEUE_KEY, JSON.stringify(events));
}

export function enqueueOfflineEvent(event: import("@/lib/kiosk/types").QueuedKioskEvent): void {
  const queue = readOfflineQueue();
  queue.push(event);
  writeOfflineQueue(queue);
}

export function removeOfflineEvents(ids: string[]): void {
  const remaining = readOfflineQueue().filter((event) => !ids.includes(event.client_event_id));
  writeOfflineQueue(remaining);
}
