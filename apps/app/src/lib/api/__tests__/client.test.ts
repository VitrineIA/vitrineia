import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import {
  __resetClientForTests,
  api,
  onUnauthenticated,
  refreshAccessToken,
} from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { tokenStore } from "@/lib/api/token";
import { callsTo, deferred, errorResponse, jsonResponse, mockApi, rejectionOf } from "@/test/http";

const token = (accessToken: string) => ({ accessToken, tokenType: "Bearer", expiresIn: 900 });

function authHeader(init: unknown): string | undefined {
  return ((init as RequestInit).headers as Record<string, string>).Authorization;
}

describe("apiClient", () => {
  beforeEach(() => __resetClientForTests());
  afterEach(() => __resetClientForTests());

  it("usa a URL base, credentials include e o Bearer em memória", async () => {
    tokenStore.set("abc");
    const fetch = mockApi({ "GET /api/me": () => jsonResponse({ ok: true }) });

    await expect(api.get("/api/me")).resolves.toEqual({ ok: true });

    const [input, init] = fetch.mock.calls[0]!;
    expect(String(input)).toBe("http://api.test/api/me");
    expect(init?.credentials).toBe("include");
    expect(authHeader(init)).toBe("Bearer abc");
  });

  it("não envia Bearer em rotas públicas", async () => {
    tokenStore.set("abc");
    const fetch = mockApi({ "GET /health": () => jsonResponse({ status: "ok" }) });
    await api.get("/health", { auth: false });
    expect(authHeader(fetch.mock.calls[0]![1])).toBeUndefined();
  });

  it("serializa query e corpo JSON e trata 204", async () => {
    const fetch = mockApi({
      "GET /api/x": () => jsonResponse([]),
      "POST /api/y": () => new Response(null, { status: 204 }),
    });
    await api.get("/api/x", { query: { page: 2, perPage: 20, empty: undefined } });
    await expect(api.post("/api/y", { a: 1 })).resolves.toBeUndefined();
    expect(String(fetch.mock.calls[0]![0])).toBe("http://api.test/api/x?page=2&perPage=20");
    const init = fetch.mock.calls[1]![1]!;
    expect(init.body).toBe('{"a":1}');
    expect((init.headers as Record<string, string>)["Content-Type"]).toBe("application/json");
  });

  describe("erros", () => {
    it("converte o corpo Error do contrato em ApiError com code, message e details", async () => {
      mockApi({
        "POST /api/auth/register": () =>
          errorResponse(422, "validation_failed", "Dados inválidos.", {
            email: ["E-mail inválido."],
            password: ["Mínimo de 8 caracteres.", "Muito comum."],
          }),
      });

      const error = await rejectionOf(api.post("/api/auth/register", {}, { auth: false }));

      expect(error).toBeInstanceOf(ApiError);
      expect(error).toMatchObject({
        status: 422,
        code: "validation_failed",
        message: "Dados inválidos.",
      });
      expect(error.details).toEqual({
        email: ["E-mail inválido."],
        password: ["Mínimo de 8 caracteres.", "Muito comum."],
      });
      expect(error.fieldError("password")).toBe("Mínimo de 8 caracteres.");
    });

    it("usa mensagem padrão quando o corpo não segue o contrato", async () => {
      mockApi({ "GET /api/x": () => new Response("<html>502</html>", { status: 502 }) });
      const error = await rejectionOf(api.get("/api/x"));
      expect(error).toMatchObject({ status: 502, code: "internal_error", details: {} });
      expect(error.message).toMatch(/algo deu errado/i);
    });

    it("transforma falha de rede em network_error", async () => {
      vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new TypeError("Failed to fetch")));
      await expect(api.get("/api/x")).rejects.toMatchObject({ status: 0, code: "network_error" });
    });
  });

  describe("refresh silencioso", () => {
    it("faz refresh em 401 unauthenticated e repete a chamada uma vez com o novo token", async () => {
      tokenStore.set("expirado");
      const fetch = mockApi({
        "GET /api/me": (_url, init) =>
          authHeader(init) === "Bearer novo"
            ? jsonResponse({ user: { id: "1" } })
            : errorResponse(401, "unauthenticated"),
        "POST /api/auth/refresh": () => jsonResponse(token("novo")),
      });

      await expect(api.get("/api/me")).resolves.toEqual({ user: { id: "1" } });
      expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(1);
      expect(callsTo(fetch, "GET /api/me")).toHaveLength(2);
      expect(tokenStore.get()).toBe("novo");
      // CSRF: refresh é POST JSON com cookie.
      const refreshInit = callsTo(fetch, "POST /api/auth/refresh")[0]![1]!;
      expect(refreshInit.credentials).toBe("include");
      expect((refreshInit.headers as Record<string, string>)["Content-Type"]).toBe(
        "application/json",
      );
    });

    it("single-flight: 401 concorrentes disparam um único refresh", async () => {
      tokenStore.set("expirado");
      const gate = deferred<Response>();
      const fetch = mockApi({
        "GET /api/a": (_url, init) =>
          authHeader(init) === "Bearer novo"
            ? jsonResponse("a")
            : errorResponse(401, "unauthenticated"),
        "GET /api/b": (_url, init) =>
          authHeader(init) === "Bearer novo"
            ? jsonResponse("b")
            : errorResponse(401, "unauthenticated"),
        "GET /api/c": (_url, init) =>
          authHeader(init) === "Bearer novo"
            ? jsonResponse("c")
            : errorResponse(401, "unauthenticated"),
        "POST /api/auth/refresh": () => gate.promise,
      });

      const all = Promise.all([api.get("/api/a"), api.get("/api/b"), api.get("/api/c")]);
      await vi.waitFor(() => expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(1));
      gate.resolve(jsonResponse(token("novo")));

      await expect(all).resolves.toEqual(["a", "b", "c"]);
      expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(1);
    });

    it("chamadas diretas concorrentes a refreshAccessToken compartilham a requisição", async () => {
      const fetch = mockApi({ "POST /api/auth/refresh": () => jsonResponse(token("t1")) });
      const [firstToken, secondToken] = await Promise.all([
        refreshAccessToken(),
        refreshAccessToken(),
      ]);
      expect(firstToken).toBe("t1");
      expect(secondToken).toBe("t1");
      expect(fetch).toHaveBeenCalledTimes(1);
      // Depois de terminar, um novo refresh faz nova requisição.
      await refreshAccessToken();
      expect(fetch).toHaveBeenCalledTimes(2);
    });

    it("não tenta refresh em 401 invalid_credentials", async () => {
      tokenStore.set("valido");
      const fetch = mockApi({
        "POST /api/me/password": () =>
          errorResponse(401, "invalid_credentials", "Senha atual incorreta."),
      });
      await expect(api.post("/api/me/password", {})).rejects.toMatchObject({
        code: "invalid_credentials",
      });
      expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(0);
      expect(tokenStore.get()).toBe("valido");
    });

    it("se o refresh falhar, limpa o token, avisa os ouvintes e propaga o 401", async () => {
      tokenStore.set("expirado");
      const listener = vi.fn();
      onUnauthenticated(listener);
      const fetch = mockApi({
        "GET /api/me": () => errorResponse(401, "unauthenticated"),
        "POST /api/auth/refresh": () => errorResponse(401, "unauthenticated"),
      });

      await expect(api.get("/api/me")).rejects.toMatchObject({
        status: 401,
        code: "unauthenticated",
      });
      expect(tokenStore.get()).toBeNull();
      expect(listener).toHaveBeenCalledTimes(1);
      expect(callsTo(fetch, "GET /api/me")).toHaveLength(1);
    });

    it("repete no máximo uma vez: um segundo 401 não gera outro refresh", async () => {
      tokenStore.set("expirado");
      const fetch = mockApi({
        "GET /api/me": () => errorResponse(401, "unauthenticated"),
        "POST /api/auth/refresh": () => jsonResponse(token("novo")),
      });
      await expect(api.get("/api/me")).rejects.toMatchObject({ code: "unauthenticated" });
      expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(1);
      expect(callsTo(fetch, "GET /api/me")).toHaveLength(2);
    });

    it("rotas públicas não fazem refresh em 401", async () => {
      const fetch = mockApi({
        "POST /api/auth/login": () =>
          errorResponse(401, "invalid_credentials", "E-mail ou senha inválidos."),
      });
      await expect(api.post("/api/auth/login", {}, { auth: false })).rejects.toMatchObject({
        code: "invalid_credentials",
      });
      expect(fetch).toHaveBeenCalledTimes(1);
    });
  });
});
