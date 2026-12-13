import { describe, expect, it } from "vitest";
import { initials, safeRedirect } from "@/lib/utils";

describe("safeRedirect", () => {
  it.each([
    ["/configuracoes/equipe", "/configuracoes/equipe"],
    ["/", "/"],
    [null, "/"],
    ["", "/"],
    ["https://evil.com", "/"],
    ["//evil.com", "/"],
    ["/\\evil.com", "/"],
    ["javascript:alert(1)", "/"],
  ])("%s -> %s", (input, expected) => {
    expect(safeRedirect(input)).toBe(expected);
  });
});

describe("initials", () => {
  it("usa primeira e última palavra", () => {
    expect(initials("Ana Maria Souza")).toBe("AS");
    expect(initials("ana")).toBe("A");
    expect(initials("")).toBe("?");
  });
});
