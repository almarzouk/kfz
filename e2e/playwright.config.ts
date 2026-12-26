import { defineConfig, devices } from "@playwright/test";

export default defineConfig({
  testDir: "./tests",
  fullyParallel: false,
  forbidOnly: Boolean(process.env.CI),
  retries: process.env.CI ? 1 : 0,
  workers: 1,
  timeout: 120_000,
  expect: { timeout: 15_000 },
  reporter: process.env.CI ? "github" : "list",
  use: {
    baseURL: process.env.E2E_BASE_URL ?? "http://127.0.0.1:3000",
    trace: "on-first-retry",
    screenshot: "only-on-failure",
  },
  projects: [
    {
      name: "desktop-chrome",
      use: { ...devices["Desktop Chrome"] },
    },
    {
      name: "mobile-safari",
      use: { ...devices["iPhone 13"] },
    },
  ],
  webServer: process.env.E2E_SKIP_WEBSERVER
    ? undefined
    : [
        {
          // PHP's own server instead of `artisan serve`: that one reads its child's
          // log line by line and hangs once Playwright stops draining the pipe.
          command:
            "php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php",
          cwd: "../api/public",
          // /up only needs the app to boot; /api/v1/health also wants a queue heartbeat.
          url: "http://127.0.0.1:8000/up",
          reuseExistingServer: !process.env.CI,
          timeout: 120_000,
          env: {
            APP_ENV: "local",
            APP_DEBUG: "true",
            PHP_CLI_SERVER_WORKERS: "4",
          },
          stderr: "ignore",
        },
        {
          command: "pnpm dev",
          cwd: "../apps/web",
          url: "http://127.0.0.1:3000/login",
          reuseExistingServer: !process.env.CI,
          timeout: 240_000,
          stdout: "pipe",
          env: {
            NEXT_PUBLIC_DEV_QUICK_LOGIN: "1",
            NEXT_PUBLIC_API_URL: "http://127.0.0.1:8000/api/v1",
          },
        },
      ],
});
