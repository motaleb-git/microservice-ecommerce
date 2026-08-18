import { describe, expect, it } from "vitest";
import {
  cn,
  formatCurrency,
  formatDate,
  formatNumber,
  formatPercent,
} from "./format";

describe("format helpers", () => {
  it("formats currency amounts", () => {
    expect(formatCurrency(12.5)).toBe("$12.50");
    expect(formatCurrency("9")).toBe("$9.00");
    expect(formatCurrency("nope")).toBe("—");
  });

  it("formats numbers and percents", () => {
    expect(formatNumber(1200)).toBe("1,200");
    expect(formatPercent(12.345)).toBe("12.35%");
  });

  it("formats valid dates", () => {
    expect(formatDate("2026-08-17T12:00:00.000Z")).toMatch(/Aug 17, 2026/);
  });

  it("joins class names", () => {
    expect(cn("a", false, null, "b")).toBe("a b");
  });
});
