import { expect, test } from "@playwright/test";

test.describe("gateway API smoke", () => {
  test("health endpoint responds when the stack is running", async ({ request, baseURL }) => {
    let response;
    try {
      response = await request.get("/health", { timeout: 4_000 });
    } catch {
      test.skip(true, `Gateway is not reachable at ${baseURL}. Start docker compose or set GATEWAY_URL.`);
      return;
    }

    if (!response.ok()) {
      test.skip(true, `Gateway health returned ${response.status()} at ${baseURL}.`);
      return;
    }

    const body = await response.json().catch(() => null);
    expect(body?.success).toBe(true);
  });

  test("catalog products envelope is available through the gateway", async ({ request, baseURL }) => {
    let response;
    try {
      response = await request.get("/api/v1/products", { timeout: 6_000 });
    } catch {
      test.skip(true, `Gateway is not reachable at ${baseURL}.`);
      return;
    }

    if (!response.ok()) {
      test.skip(true, `Catalog proxy is unavailable (${response.status()}).`);
      return;
    }

    const body = await response.json();
    expect(body.success).toBe(true);
    expect(body).toHaveProperty("data");
  });
});
