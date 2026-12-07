import type { BadgeVariant } from "@werkstattos/ui";
import type { BillingStatus } from "./types";

export const billingStatusLabels: Record<BillingStatus, string> = {
  trialing: "Testphase",
  active: "Aktiv",
  past_due: "Zahlung überfällig",
  suspended: "Gesperrt",
  cancelled: "Gekündigt",
};

export function workshopStatus(status: BillingStatus, isSuspended: boolean): { label: string; variant: BadgeVariant } {
  if (isSuspended) {
    return { label: "Gesperrt", variant: "destructive" };
  }

  switch (status) {
    case "active":
      return { label: billingStatusLabels.active, variant: "success" };
    case "trialing":
      return { label: billingStatusLabels.trialing, variant: "info" };
    case "past_due":
      return { label: billingStatusLabels.past_due, variant: "warning" };
    case "cancelled":
      return { label: billingStatusLabels.cancelled, variant: "secondary" };
    default:
      return { label: billingStatusLabels[status] ?? status, variant: "secondary" };
  }
}

export const roleLabels: Record<string, string> = {
  owner: "Inhaber",
  manager: "Werkstattleitung",
  service_advisor: "Serviceberater",
  mechanic: "Mechaniker",
  office: "Büro",
};

export function roleLabel(role: string): string {
  return roleLabels[role] ?? role;
}

export const actorTypeLabels: Record<string, string> = {
  user: "Werkstatt-Nutzer",
  platform_admin: "Plattform-Admin",
  system: "System",
};

const actionLabels: Record<string, string> = {
  "platform.admin.login": "Admin-Anmeldung",
  "platform.workshop.suspended": "Werkstatt gesperrt",
  "platform.workshop.reactivated": "Werkstatt reaktiviert",
  "platform.workshop.plan_changed": "Tarif geändert",
  "platform.workshop.feature_override_changed": "Feature-Override geändert",
  "platform.user.locked": "Nutzer gesperrt",
  "platform.user.unlocked": "Nutzer entsperrt",
  created: "Angelegt",
  updated: "Geändert",
  deleted: "Gelöscht",
};

export function actionLabel(action: string): string {
  return actionLabels[action] ?? action;
}

export const featureSourceLabels: Record<string, string> = {
  default: "Standard",
  plan: "Tarif",
  override: "Override",
  kill_switch: "Global aus",
};

export const planLimitLabels: Record<string, string> = {
  users: "Nutzer",
  locations: "Standorte",
  automation_sends: "Automations-Versand / Monat",
  ai_actions: "KI-Aktionen / Monat",
  storage_gb: "Speicher (GB)",
};
