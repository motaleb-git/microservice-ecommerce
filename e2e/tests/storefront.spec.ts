import { expect, test } from "@playwright/test";

test.describe("storefront smoke", () => {
  test("home page renders brand and shop CTA", async ({ page }) => {
    await page.goto("/");
    await expect(page.getByRole("link", { name: "Northline" }).first()).toBeVisible();
    await expect(page.getByRole("heading", { name: /Quiet essentials/i })).toBeVisible();
    await expect(page.getByRole("link", { name: "Shop the collection" })).toBeVisible();
  });

  test("login page shows email and password fields", async ({ page }) => {
    await page.goto("/login");
    await expect(page.getByRole("heading", { name: "Sign in" })).toBeVisible();
    await expect(page.getByLabel("Email")).toBeVisible();
    await expect(page.getByLabel("Password")).toBeVisible();
    await expect(page.getByRole("button", { name: "Sign in" })).toBeVisible();
  });
});
