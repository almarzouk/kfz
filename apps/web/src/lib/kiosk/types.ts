export type KioskStation = {
  id: string;
  name: string;
  is_active: boolean;
  is_pairing_pending: boolean;
  pairing_expires_at?: string | null;
  paired_at?: string | null;
  last_seen_at?: string | null;
  revoked_at?: string | null;
};

export type KioskEmployee = {
  id: string;
  display_name: string;
  color?: string | null;
};

export type KioskAction = "kommen" | "pause" | "gehen" | "work_start";

export type QueuedKioskEvent = {
  client_event_id: string;
  action: KioskAction;
  employee_id: string;
  occurred_at: string;
  work_order_id?: string;
  work_order_number?: string;
};

export type PairKioskResponse = {
  station_token: string;
  station: KioskStation;
  company_name?: string | null;
};

export type CreateKioskStationResponse = {
  station: KioskStation;
  pairing_code: string;
};
