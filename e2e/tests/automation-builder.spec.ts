import { expect, test } from "@playwright/test";
import { loginViaApi } from "../helpers/api";

test.describe("Automation builder", () => {
  test.beforeEach(async ({ request }) => {
    await loginViaApi(request, "demo@zunfta.de", "Password123!");
  });

  test("build R4-equivalent inspection rule from scratch", async ({ page }) => {
    await page.goto("/login");
    await page.getByRole("button", { name: "Owner" }).click();
    await expect(page).toHaveURL(/\/dashboard/);

    await page.goto("/automationen/regeln/neu");
    await expect(page.getByRole("heading", { name: "Neue Regel" })).toBeVisible();

    await page.getByLabel("Name").fill("Inspektion E2E");
    await page.getByRole("button", { name: "Speichern" }).click();

    await expect(page).toHaveURL(/\/automationen\/regeln\/.+/);
    await expect(page.getByText("Version 1")).toBeVisible();

    await page.getByRole("button", { name: "Vorschau & Aktivieren" }).click();
    await expect(page.getByRole("heading", { name: "Vorschau vor Aktivierung" })).toBeVisible();
    await page.getByRole("button", { name: "Aktivieren", exact: true }).click();

    await expect(page.getByText("Aktiv", { exact: true })).toBeVisible();
  });
});
