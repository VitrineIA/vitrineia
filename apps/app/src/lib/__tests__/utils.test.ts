import { describe, expect, it } from "vitest";
import { initials, safeRedirect } from "@/lib/utils";

describe("safeRedirect", () => {
  it.each([
    ["/configuracoes/equipe", "/configuracoes/equipe"],
    ["/", "/"],
    [null, "/painel"],
    ["", "/painel"],
    ["https://evil.com", "/painel"],
    ["//evil.com", "/painel"],
    ["/\\evil.com", "/painel"],
    ["javascript:alert(1)", "/painel"],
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
