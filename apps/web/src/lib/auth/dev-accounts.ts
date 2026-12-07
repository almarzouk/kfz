export const DEV_LOGIN_PASSWORD = "Password123!";

export type DevQuickLoginAccount = {
  label: string;
  email: string;
  description: string;
};

export const DEV_QUICK_LOGIN_ACCOUNTS: DevQuickLoginAccount[] = [
  {
    label: "Owner",
    email: "demo@zunfta.de",
    description: "Vollzugriff · Einstellungen",
  },
  {
    label: "Manager",
    email: "manager@zunfta.de",
    description: "Werkstattleitung",
  },
  {
    label: "Serviceberater",
    email: "berater@zunfta.de",
    description: "Annahme & Kunden",
  },
  {
    label: "Mechaniker",
    email: "mechanic@zunfta.de",
    description: "Werkstatt · eingeschränkt",
  },
  {
    label: "Büro",
    email: "office@zunfta.de",
    description: "Rechnungen & Backoffice",
  },
];

export const isDevQuickLoginEnabled =
  process.env.NODE_ENV === "development" ||
  process.env.NEXT_PUBLIC_DEV_QUICK_LOGIN === "1";
