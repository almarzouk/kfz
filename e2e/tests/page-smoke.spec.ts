import { test, expect, type APIRequestContext, type Page } from "@playwright/test";

const WEB_ORIGIN = process.env.E2E_BASE_URL ?? "http://localhost:3000";
const API_BASE = `${WEB_ORIGIN}/api/v1`;

const STATIC_PAGES = [
  "/login",
  "/dashboard",
  "/kunden",
  "/fahrzeuge",
  "/fahrzeuge/neu",
  "/rechnungen",
  "/angebote",
  "/zahlungen",
  "/auftraege",
  "/auftraege/plantafel",
  "/termine",
  "/berichte/datev",
  "/annahme",
  "/lager",
  "/reifenhotel",
  "/abos",
  "/automationen",
  "/automationen/protokoll",
  "/automationen/regeln/neu",
  "/team",
  "/team/zeiten",
  "/einstellungen",
  "/einstellungen/datev",
  "/einstellungen/service-mapping",
  "/einstellungen/abrechnung",
  "/einstellungen/kiosk",
  "/einstellungen/datenschutz",
  "/einstellungen/import",
  "/scan",
] as const;

const ERROR_MARKERS = [
  "Application error",
  "Internal Server Error",
  "Unhandled Runtime Error",
  "This page could not be found",
  "Something went wrong",
  "ChunkLoadError",
];

type Ids = {
  customerId?: string;
  vehicleId?: string;
  workOrderId?: string;
  invoiceId?: string;
  quoteId?: string;
  employeeId?: string;
  automationRuleId?: string;
};

async function loginViaWeb(request: APIRequestContext) {
  await request.get(`${WEB_ORIGIN}/sanctum/csrf-cookie`);
  const state = await request.storageState();
  const xsrf = state.cookies.find((cookie) => cookie.name === "XSRF-TOKEN")?.value;
  const response = await request.post(`${API_BASE}/auth/login`, {
    headers: xsrf
      ? { "X-XSRF-TOKEN": decodeURIComponent(xsrf) }
      : undefined,
    data: {
      email: "demo@zunfta.de",
      password: "Password123!",
    },
  });

  if (!response.ok()) {
    throw new Error(`Login failed: ${response.status()} ${await response.text()}`);
  }
}

async function firstId(request: APIRequestContext, path: string): Promise<string | undefined> {
  const response = await request.get(`${API_BASE}${path}`);
  if (!response.ok()) return undefined;
  const body = await response.json();
  const rows = body.data ?? body;
  if (Array.isArray(rows) && rows[0]?.id) return String(rows[0].id);
  return undefined;
}

async function resolveIds(request: APIRequestContext): Promise<Ids> {
  return {
    customerId: await firstId(request, "/customers?per_page=1"),
    vehicleId: await firstId(request, "/vehicles?per_page=1"),
    workOrderId: await firstId(request, "/work-orders?per_page=1"),
    invoiceId: await firstId(request, "/billing-documents?type=invoice&per_page=1"),
    quoteId: await firstId(request, "/billing-documents?type=quote&per_page=1"),
    employeeId: await firstId(request, "/employees?per_page=1"),
    automationRuleId: await firstId(request, "/automation/rules?per_page=1"),
  };
}

async function assertPageHealthy(page: Page, path: string) {
  const response = await page.goto(path, { waitUntil: "domcontentloaded", timeout: 45_000 });
  const status = response?.status() ?? 0;
  expect(status, `${path} HTTP status`).toBeLessThan(500);

  await page.waitForLoadState("networkidle", { timeout: 15_000 }).catch(() => undefined);
  await page.waitForTimeout(250);

  const bodyText = await page.locator("body").innerText();
  for (const marker of ERROR_MARKERS) {
    expect(bodyText, `${path} contains "${marker}"`).not.toContain(marker);
  }

  if (path !== "/login") {
    expect(page.url(), `${path} redirected to login`).not.toMatch(/\/login(?:\?|$)/);
  }
}

test.describe("all pages smoke", () => {
  test("visits every app page without crash", async ({ browser, playwright }) => {
    test.setTimeout(360_000);

    const api = await playwright.request.newContext({
      baseURL: WEB_ORIGIN,
      extraHTTPHeaders: {
        Origin: WEB_ORIGIN,
        Referer: `${WEB_ORIGIN}/`,
      },
    });

    await loginViaWeb(api);
    const ids = await resolveIds(api);
    const storage = await api.storageState();
    await api.dispose();

    const context = await browser.newContext({
      baseURL: WEB_ORIGIN,
      storageState: storage,
    });
    const page = await context.newPage();

    await page.goto("/dashboard", { waitUntil: "domcontentloaded" });
    await expect(page).toHaveURL(/\/dashboard/, { timeout: 45_000 });

    const results: Array<{ path: string; ok: boolean; detail: string }> = [];

    const dynamicPages = [
      ids.customerId ? `/kunden/${ids.customerId}` : null,
      ids.customerId ? `/kunden/${ids.customerId}?tab=vehicles` : null,
      ids.customerId ? `/kunden/${ids.customerId}?tab=orders` : null,
      ids.customerId ? `/kunden/${ids.customerId}/kommunikation` : null,
      ids.vehicleId ? `/fahrzeuge/${ids.vehicleId}` : null,
      ids.workOrderId ? `/auftraege/${ids.workOrderId}` : null,
      ids.invoiceId ? `/rechnungen/${ids.invoiceId}` : null,
      ids.quoteId ? `/angebote/${ids.quoteId}` : null,
      ids.employeeId ? `/team/${ids.employeeId}` : null,
      ids.automationRuleId ? `/automationen/regeln/${ids.automationRuleId}` : null,
    ].filter((path): path is string => Boolean(path));

    for (const path of [...STATIC_PAGES, ...dynamicPages]) {
      try {
        await assertPageHealthy(page, path);
        results.push({ path, ok: true, detail: "ok" });
      } catch (error) {
        results.push({
          path,
          ok: false,
          detail: error instanceof Error ? error.message : String(error),
        });
      }
    }

    const failed = results.filter((item) => !item.ok);
    const summary = results
      .map((item) => `${item.ok ? "PASS" : "FAIL"} ${item.path}${item.ok ? "" : ` — ${item.detail}`}`)
      .join("\n");

    // eslint-disable-next-line no-console
    console.log(`\n=== Page smoke results (${results.length}) ===\n${summary}\n`);
    // eslint-disable-next-line no-console
    console.log("Resolved IDs:", ids);

    await context.close();

    expect(
      failed,
      failed.map((item) => `${item.path}: ${item.detail}`).join("\n"),
    ).toEqual([]);
  });
});
