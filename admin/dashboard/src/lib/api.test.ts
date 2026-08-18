import { describe, expect, it } from "vitest";
import { unwrapList } from "./api";

describe("unwrapList", () => {
  it("normalizes null, object, and array payloads", () => {
    expect(unwrapList(null)).toEqual([]);
    expect(unwrapList({ id: 1 })).toEqual([{ id: 1 }]);
    expect(unwrapList([{ id: 1 }, { id: 2 }])).toEqual([{ id: 1 }, { id: 2 }]);
  });
});
