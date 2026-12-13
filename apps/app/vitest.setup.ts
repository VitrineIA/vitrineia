import "@testing-library/jest-dom/vitest";
import { cleanup } from "@testing-library/react";
import { afterEach, beforeEach, vi } from "vitest";
import { navigation } from "./src/test/navigation";

// `next/navigation` é mockado em todos os testes; ajuste `navigation.pathname`, `searchParams`, `params`.
vi.mock("next/navigation", async () => (await import("./src/test/navigation")).navigationMock);

// Nenhum teste faz chamada de rede real: qualquer fetch não mockado falha.
beforeEach(() => {
  navigation.reset();
  vi.stubGlobal(
    "fetch",
    vi.fn(() => Promise.reject(new Error("fetch não mockado no teste"))),
  );
});

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
  window.localStorage.clear();
});
