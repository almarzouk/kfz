"use client";

import { syncKioskEvents, submitKioskAction } from "@/lib/kiosk/api";
import {
  enqueueOfflineEvent,
  getKioskToken,
  readOfflineQueue,
  removeOfflineEvents,
} from "@/lib/kiosk/storage";
import type { KioskAction, QueuedKioskEvent } from "@/lib/kiosk/types";

function createEventId(): string {
  if (typeof crypto !== "undefined" && "randomUUID" in crypto) {
    return crypto.randomUUID();
  }

  return `${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

export async function performKioskAction(input: {
  employeeId: string;
  action: KioskAction;
  workOrderId?: string;
  workOrderNumber?: string;
}): Promise<void> {
  const token = getKioskToken();

  if (!token) {
    throw new Error("Kiosk nicht gekoppelt.");
  }

  const occurredAt = new Date().toISOString();
  const clientEventId = createEventId();

  const payload = {
    employee_id: input.employeeId,
    action: input.action,
    work_order_id: input.workOrderId,
    work_order_number: input.workOrderNumber,
    occurred_at: occurredAt,
  };

  try {
    await submitKioskAction(token, payload);
    await flushOfflineQueue(token);
  } catch {
    const queued: QueuedKioskEvent = {
      client_event_id: clientEventId,
      action: input.action,
      employee_id: input.employeeId,
      occurred_at: occurredAt,
      work_order_id: input.workOrderId,
      work_order_number: input.workOrderNumber,
    };

    enqueueOfflineEvent(queued);
    throw new Error("Offline gespeichert — wird synchronisiert, sobald die Verbindung steht.");
  }
}

export async function flushOfflineQueue(token?: string | null): Promise<number> {
  const resolvedToken = token ?? getKioskToken();
  const queue = readOfflineQueue();

  if (!resolvedToken || queue.length === 0) {
    return 0;
  }

  const results = await syncKioskEvents(resolvedToken, queue);
  const syncedIds = results
    .filter((result) => result.status === "synced" || result.status === "duplicate")
    .map((result) => result.client_event_id);

  removeOfflineEvents(syncedIds);

  return syncedIds.length;
}

export function playKioskSuccessTone(): void {
  if (typeof window === "undefined") {
    return;
  }

  try {
    const context = new AudioContext();
    const oscillator = context.createOscillator();
    const gain = context.createGain();
    oscillator.type = "sine";
    oscillator.frequency.value = 880;
    gain.gain.value = 0.08;
    oscillator.connect(gain);
    gain.connect(context.destination);
    oscillator.start();
    oscillator.stop(context.currentTime + 0.15);
  } catch {
    // optional feedback
  }
}
