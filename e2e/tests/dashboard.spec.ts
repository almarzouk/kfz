import { expect, test } from "@playwright/test";

test.describe("Dashboard", () => {
  test("seeded tenant shows non-empty dashboard cards", async ({ page }) => {
    await page.goto("/login");
    await page.getByRole("button", { name: "Owner" }).click();
    await expect(page).toHaveURL(/\/dashboard/);

    await expect(page.getByText("Umsatz (Monat)")).toBeVisible();
    await expect(page.getByText("Offene Freigaben")).toBeVisible();
    await expect(page.getByText("Automatisierung")).toBeVisible();
    await expect(page.getByText("Heute")).toBeVisible();

    const statCards = page.locator('[class*="StatCard"], .rounded-xl').filter({ hasText: "€" });
    await expect(statCards.first()).toBeVisible();
  });
});
