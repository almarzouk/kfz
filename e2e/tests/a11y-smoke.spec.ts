import { test, expect } from "@playwright/test";
import AxeBuilder from "@axe-core/playwright";
import { loginViaApi } from "../helpers/api";

const TOP_SCREENS = [
  { path: "/login", name: "Login", authenticated: false },
  { path: "/dashboard", name: "Dashboard", authenticated: true },
  { path: "/kunden", name: "Kunden", authenticated: true },
  { path: "/fahrzeuge", name: "Fahrzeuge", authenticated: true },
  { path: "/rechnungen", name: "Rechnungen", authenticated: true },
  { path: "/auftraege", name: "Aufträge", authenticated: true },
  { path: "/termine", name: "Termine", authenticated: true },
  { path: "/automationen", name: "Automationen", authenticated: true },
  { path: "/team", name: "Team", authenticated: true },
  { path: "/einstellungen", name: "Einstellungen", authenticated: true },
] as const;

async function loginAsOwner(page: import("@playwright/test").Page) {
  await page.goto("/login");
  await page.getByRole("button", { name: "Owner" }).click();
  await expect(page).toHaveURL(/\/dashboard/);
}

test.describe("accessibility smoke", () => {
  test.beforeEach(async ({ request }) => {
    await loginViaApi(request, "demo@zunfta.de", "Password123!");
  });

  for (const screen of TOP_SCREENS) {
    test(`${screen.name} has no serious or critical axe violations`, async ({ page }, testInfo) => {
      test.skip(testInfo.project.name === "mobile-safari", "Desktop-first a11y sweep");

      if (screen.authenticated) {
        await loginAsOwner(page);
      }

      await page.goto(screen.path);
      await page.waitForLoadState("networkidle");

      const results = await new AxeBuilder({ page })
        .disableRules(["color-contrast"])
        .analyze();

      const blocking = results.violations.filter(
        (violation) => violation.impact === "critical" || violation.impact === "serious",
      );

      expect(
        blocking,
        blocking.map((violation) => `${violation.id}: ${violation.help}`).join("\n"),
      ).toEqual([]);
    });
  }
});
