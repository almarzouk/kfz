import { expect, test, type Locator, type Page } from "@playwright/test";
import { ensurePlantafelDragFixture, loginViaApi } from "../helpers/api";

async function dragToCell(page: Page, source: Locator, target: Locator) {
  const sourceBox = await source.boundingBox();
  const targetBox = await target.boundingBox();

  if (!sourceBox || !targetBox) {
    throw new Error("Drag targets are not visible");
  }

  const startX = sourceBox.x + sourceBox.width / 2;
  const startY = sourceBox.y + sourceBox.height / 2;
  const endX = targetBox.x + targetBox.width / 2;
  const endY = targetBox.y + targetBox.height / 2;

  await page.mouse.move(startX, startY);
  await page.mouse.down();
  await page.mouse.move(startX + 12, startY + 12, { steps: 3 });
  await page.mouse.move(endX, endY, { steps: 20 });
  await page.mouse.up();
}

test.describe("Plantafel", () => {
  test.beforeEach(async ({ request }) => {
    await loginViaApi(request, "demo@zunfta.de", "Password123!");
  });

  test("plantafel page loads behind feature gate", async ({ page }) => {
    await page.goto("/login");
    await page.getByRole("button", { name: "Owner" }).click();
    await expect(page).toHaveURL(/\/dashboard/);

    await page.goto("/auftraege/plantafel");
    await expect(page.getByRole("heading", { name: "Plantafel" })).toBeVisible();
  });

  test("drag appointment to another resource persists reschedule", async ({ page, request }, testInfo) => {
    test.skip(testInfo.project.name === "mobile-safari", "DnD drag is desktop-only");

    const fixture = await ensurePlantafelDragFixture(request);

    await page.goto("/login");
    await page.getByRole("button", { name: "Owner" }).click();
    await expect(page).toHaveURL(/\/dashboard/);

    await page.goto("/auftraege/plantafel");
    await expect(page.getByRole("heading", { name: "Plantafel" })).toBeVisible();

    const source = page.getByTestId(`plantafel-appointment-${fixture.appointment.id}`);
    const target = page.getByTestId(
      `plantafel-cell-${fixture.targetResourceId}-${fixture.day}`,
    );

    await expect(source).toBeVisible();
    await expect(target).toBeVisible();

    const patchResponse = page.waitForResponse(
      (response) =>
        response.url().includes(`/appointments/${fixture.appointment.id}`) &&
        response.request().method() === "PATCH" &&
        response.ok(),
    );

    await dragToCell(page, source, target);
    await patchResponse;

    await expect(
      page.getByTestId(`plantafel-cell-${fixture.targetResourceId}-${fixture.day}`).getByTestId(
        `plantafel-appointment-${fixture.appointment.id}`,
      ),
    ).toBeVisible();
  });
});
