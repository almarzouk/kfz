export type DashboardKpis = {
  revenue_mtd_cents: number;
  revenue_mtd_change_percent: number | null;
  open_approvals_count: number;
  open_approvals_urgent_count: number;
  overdue_invoices_cents: number;
  overdue_invoices_count: number;
  today_appointments_count: number;
  today_appointments_open_count: number;
  open_work_orders_count: number;
  open_invoices_count: number;
};

export type DashboardAutomation = {
  attributed_revenue_cents: number;
  attributed_revenue_mtd_cents: number;
  next_sends_count: number;
  next_sends: Array<{
    id: string;
    planned_at: string | null;
    recipe_name: string | null;
    channel: string | null;
  }>;
};

export type DashboardToday = {
  appointments: Array<{
    id: string;
    starts_at: string | null;
    ends_at: string | null;
    title: string;
    status: string;
    customer_name: string | null;
    vehicle_plate: string | null;
  }>;
  ready_for_pickup: Array<{
    id: string;
    number: string | null;
    customer_name: string | null;
    vehicle_plate: string | null;
    vehicle_model: string;
    vehicle_color?: string | null;
  }>;
};

export type DashboardUtilization = {
  days: Array<{
    date: string;
    booked_minutes: number;
    capacity_minutes: number;
    utilization_percent: number;
  }>;
};

export type DashboardRecentOrder = {
  id: string;
  number: string | null;
  status: string;
  status_label: string | null;
  customer_name: string | null;
  vehicle_plate: string | null;
  vehicle_model: string;
  gross_cents: number;
  has_pending_approval: boolean;
};

export type DashboardData = {
  kpis: DashboardKpis;
  automation: DashboardAutomation;
  today: DashboardToday;
  utilization: DashboardUtilization;
  recent_orders: DashboardRecentOrder[];
};
