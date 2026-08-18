import { describe, expect, it } from "vitest";
import { canAccessNav, hasStaffAccess, isStaffRole, visibleNavItems } from "./rbac";

describe("admin RBAC", () => {
  it("recognizes staff roles", () => {
    expect(isStaffRole("admin")).toBe(true);
    expect(isStaffRole("customer")).toBe(false);
    expect(hasStaffAccess(["customer"])).toBe(false);
    expect(hasStaffAccess(["support"])).toBe(true);
  });

  it("lets admins see every nav item", () => {
    const keys = visibleNavItems(["admin"]).map((item) => item.key);
    expect(keys).toContain("users");
    expect(keys).toContain("permissions");
    expect(canAccessNav(["admin"], "analytics")).toBe(true);
  });

  it("limits warehouse managers to operations nav", () => {
    const keys = visibleNavItems(["warehouse_manager"]).map((item) => item.key);
    expect(keys).toEqual(["dashboard", "inventory", "shipping", "settings"]);
    expect(canAccessNav(["warehouse_manager"], "coupons")).toBe(false);
  });
});
