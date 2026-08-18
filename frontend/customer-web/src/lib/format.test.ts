import { describe, expect, it } from "vitest";
import { formatMoney, isUuid, primaryImageUrl } from "./format";

describe("storefront format helpers", () => {
  it("formats currency with a stable USD symbol", () => {
    expect(formatMoney("USD", 19.9)).toMatch(/19\.90/);
  });

  it("picks the primary product image", () => {
    expect(
      primaryImageUrl([
        { url: "/a.jpg", is_primary: false },
        { url: "/b.jpg", is_primary: true },
      ]),
    ).toBe("/b.jpg");
    expect(primaryImageUrl(null)).toBeNull();
  });

  it("validates uuid strings", () => {
    expect(isUuid("11111111-1111-4111-8111-111111111111")).toBe(true);
    expect(isUuid("acme-phone-x")).toBe(false);
  });
});
