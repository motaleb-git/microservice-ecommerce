import { expect, test } from "@playwright/test";

test.describe("admin smoke", () => {
  test("login page is shown for unauthenticated visitors", async ({ page }) => {
    await page.goto("/login");
    await expect(page.getByText("Northline Admin")).toBeVisible();
    await expect(page.getByLabel("Email")).toBeVisible({ timeout: 15_000 });
    await expect(page.getByLabel("Password")).toBeVisible();
    await expect(page.getByRole("button", { name: "Sign in" })).toBeVisible();
  });

  test("root redirects unauthenticated users toward login", async ({ page }) => {
    await page.goto("/");
    await expect(page).toHaveURL(/\/login/, { timeout: 15_000 });
    await expect(page.getByLabel("Email")).toBeVisible({ timeout: 15_000 });
  });
});
