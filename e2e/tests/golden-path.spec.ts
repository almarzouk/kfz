import { expect, test } from "@playwright/test";
import {
  addWorkOrderItem,
  createCustomer,
  createInvoiceFromWorkOrder,
  createVehicle,
  createWorkOrder,
  fetchWorkOrderStatus,
  E2E_EMAIL,
  E2E_PASSWORD,
  issueApprovalLink,
  loginViaApi,
  recordPayment,
  transitionWorkOrder,
} from "../helpers/api";

test.describe("Golden path", () => {
  test("login through approval link to payment", async ({ page, request }) => {
    await loginViaApi(request, E2E_EMAIL, E2E_PASSWORD);

    await page.goto("/login");
    if (process.env.E2E_EMAIL) {
      // Deployed builds have no dev quick-login buttons.
      await page.locator("#email").fill(E2E_EMAIL);
      await page.locator("#password").fill(E2E_PASSWORD);
      await page.locator("form button[type=submit]").click();
    } else {
      await page.getByRole("button", { name: "Owner" }).click();
    }
    await expect(page).toHaveURL(/\/dashboard/);

    const customer = await createCustomer(request, { first: "E2E", last: "Golden" });
    const customerId = customer.data?.id ?? customer.id;
    const vehicle = await createVehicle(request, customerId, "E2E-GP 1");
    const vehicleId = vehicle.data?.id ?? vehicle.id;
    const workOrder = await createWorkOrder(request, customerId, vehicleId);
    const workOrderId = workOrder.data?.id ?? workOrder.id;

    await addWorkOrderItem(request, workOrderId, "Bremsen prüfen");
    await transitionWorkOrder(request, workOrderId, "diagnose");
    await transitionWorkOrder(request, workOrderId, "kva_versendet");

    const link = await issueApprovalLink(request, workOrderId);
    const approvalUrl = link.data?.url ?? link.url;
    const token = approvalUrl.split("/freigabe/")[1];

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`/freigabe/${token}`);

    await expect(page.getByText("Kostenvoranschlag freigeben")).toBeVisible();
    await page.getByText("Alle auswählen").click();
    await page.getByRole("button", { name: "Ausgewählte Positionen freigeben" }).click();
    await expect(page.getByText("Vielen Dank!")).toBeVisible();

    // The customer's answer moves the order on its own.
    expect(await fetchWorkOrderStatus(request, workOrderId)).toBe("freigabe_erhalten");
    await transitionWorkOrder(request, workOrderId, "in_arbeit");
    await transitionWorkOrder(request, workOrderId, "qualitaetskontrolle");
    await transitionWorkOrder(request, workOrderId, "fertig_zur_abholung");
    await transitionWorkOrder(request, workOrderId, "abgeschlossen");

    const invoice = await createInvoiceFromWorkOrder(request, workOrderId);
    const documentId = invoice.data?.id ?? invoice.id;
    const grossCents = invoice.data?.totals?.gross_cents ?? 11781;

    await recordPayment(request, documentId, grossCents);

    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto("/zahlungen");
    // The navigation carries the same word, so ask for the page title.
    await expect(page.getByRole("heading", { name: "Zahlungen", exact: true })).toBeVisible();
  });
});
