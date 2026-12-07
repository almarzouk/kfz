export const productName =
  process.env.NEXT_PUBLIC_PRODUCT_NAME ?? "Zunfta";

export const branding = {
  productName,
  tagline: "Deine Werkstatt läuft. Automatisch.",
  supportEmail:
    process.env.NEXT_PUBLIC_SUPPORT_EMAIL ?? "support@zunfta.de",
} as const;
