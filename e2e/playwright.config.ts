import { defineConfig, devices } from "@playwright/test";

const skipWebServer = process.env.E2E_NO_WEBSERVER === "1";
const storefrontUrl = process.env.STOREFRONT_URL ?? "http://127.0.0.1:3000";
const adminUrl = process.env.ADMIN_URL ?? "http://127.0.0.1:3001";
const gatewayUrl = process.env.GATEWAY_URL ?? "http://127.0.0.1:8000";

export default defineConfig({
  testDir: "./tests",
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 1 : 0,
  timeout: 30_000,
  use: {
    trace: "on-first-retry",
  },
  projects: [
    {
      name: "storefront",
      testMatch: /storefront\.spec\.ts/,
      use: { ...devices["Desktop Chrome"], baseURL: storefrontUrl },
    },
    {
      name: "admin",
      testMatch: /admin\.spec\.ts/,
      use: { ...devices["Desktop Chrome"], baseURL: adminUrl },
    },
    {
      name: "api",
      testMatch: /api\.spec\.ts/,
      use: { baseURL: gatewayUrl },
    },
  ],
  webServer: skipWebServer
    ? undefined
    : [
        {
          command: "npm run dev -- --hostname 127.0.0.1 --port 3000",
          cwd: "../frontend/customer-web",
          url: storefrontUrl,
          reuseExistingServer: !process.env.CI,
          timeout: 120_000,
        },
        {
          command: "npm run dev -- --hostname 127.0.0.1",
          cwd: "../admin/dashboard",
          url: adminUrl,
          reuseExistingServer: !process.env.CI,
          timeout: 120_000,
        },
      ],
});
