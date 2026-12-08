import { test, expect } from "@playwright/test";

/**
 * One-click demo login (read-only demo workshop and demo platform admin).
 * Runs only where the API offers it (KFZ_DEMO_LOGIN_ENABLED=true), e.g.
 *   E2E_SKIP_WEBSERVER=1 E2E_BASE_URL=https://kfz.<host> \
 *   E2E_ADMIN_URL=https://admin-kfz.<host> pnpm --dir e2e exec playwright test demo-login
 */
const WEB_ORIGIN = process.env.E2E_BASE_URL ?? "http://127.0.0.1:3000";
const API_BASE = process.env.E2E_API_URL ?? `${WEB_ORIGIN}/api/v1`;
const ADMIN_ORIGIN = process.env.E2E_ADMIN_URL;

test("workshop: one click signs in the read-only demo account", async ({ page, request }) => {
  const status = await request.get(`${API_BASE}/auth/demo-login`).then((r) => r.json()).catch(() => null);
  test.skip(!status?.enabled, "Demo login is not enabled on this instance");

  await page.goto("/login");
  const section = page.getByTestId("demo-login");
  await expect(section.getByRole("heading", { name: "Demo ausprobieren" })).toBeVisible();
  await section.getByTestId("demo-login-werkstatt").click();

  await expect(page).not.toHaveURL(/\/login/);
  const me = await page.evaluate(async (api) => {
    const r = await fetch(`${api}/me`, { credentials: "include", headers: { Accept: "application/json" } });
    return r.json();
  }, API_BASE);
  expect(JSON.stringify(me)).toContain("demo@kfz.example");
});

test("landing page: offers login and opens the demo with one click", async ({ page, request }) => {
  await page.goto("/");
  await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
  await expect(page.getByTestId("landing-login").first()).toHaveAttribute("href", "/login");

  const status = await request.get(`${API_BASE}/auth/demo-login`).then((r) => r.json()).catch(() => null);
  test.skip(!status?.enabled, "Demo login is not enabled on this instance");

  await page.getByTestId("landing-demo-login").first().click();
  await expect(page).not.toHaveURL(/\/(login)?$/);
});

test("admin: one click signs in the read-only demo admin", async ({ page, request }) => {
  test.skip(!ADMIN_ORIGIN, "E2E_ADMIN_URL not set");
  const status = await request.get(`${ADMIN_ORIGIN}/api/v1/admin/auth/demo-login`).then((r) => r.json()).catch(() => null);
  test.skip(!status?.enabled, "Demo login is not enabled on this instance");

  await page.goto(`${ADMIN_ORIGIN}/login`);
  await page.getByTestId("demo-login-admin").click();
  await expect(page).not.toHaveURL(/\/login/);

  const me = await page.evaluate(async () => {
    const r = await fetch("/api/v1/admin/auth/me", { credentials: "include", headers: { Accept: "application/json" } });
    return r.json();
  });
  expect(me.data.is_demo).toBe(true);
  expect(me.data.email).toBe("demo-admin@kfz.example");
});
