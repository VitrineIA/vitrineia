import { vi } from "vitest";
import type { ApiError } from "@/lib/api/errors";

export function jsonResponse(body: unknown, status = 200): Response {
  return new Response(body === undefined ? null : JSON.stringify(body), {
    status,
    headers: { "Content-Type": "application/json" },
  });
}

export function emptyResponse(status = 204): Response {
  return new Response(null, { status });
}

export function errorResponse(
  status: number,
  code: string,
  message = "erro",
  details?: Record<string, string[]>,
): Response {
  return jsonResponse({ error: { code, message, ...(details ? { details } : {}) } }, status);
}

type Handler = (url: URL, init: RequestInit) => Response | Promise<Response>;

/**
 * Mock de fetch por rota: `"POST /api/auth/login": () => jsonResponse(...)`.
 * Rotas não mapeadas falham o teste. Retorna o mock para inspecionar chamadas.
 */
export function mockApi(routes: Record<string, Handler>) {
  const fetchMock = vi.fn(async (input: RequestInfo | URL, init: RequestInit = {}) => {
    const url = new URL(typeof input === "string" ? input : input.toString());
    const key = `${(init.method ?? "GET").toUpperCase()} ${url.pathname}`;
    const handler = routes[key];
    if (!handler) throw new Error(`Rota não mockada: ${key}`);
    return handler(url, init);
  });
  vi.stubGlobal("fetch", fetchMock);
  return fetchMock;
}

/** Chamadas feitas a uma rota (`"GET /api/me"`). */
export function callsTo(fetchMock: ReturnType<typeof mockApi>, key: string) {
  return fetchMock.mock.calls.filter(([input, init]) => {
    const url = new URL(typeof input === "string" ? input : input.toString());
    return (
      `${((init as RequestInit | undefined)?.method ?? "GET").toUpperCase()} ${url.pathname}` ===
      key
    );
  });
}

export function deferred<T>() {
  let resolve!: (value: T) => void;
  const promise = new Promise<T>((resolvePromise) => {
    resolve = resolvePromise;
  });
  return { promise, resolve };
}

/** Aguarda a rejeição e devolve o erro tipado como `ApiError`. */
export async function rejectionOf(promise: Promise<unknown>): Promise<ApiError> {
  try {
    await promise;
  } catch (error) {
    return error as ApiError;
  }
  throw new Error("Esperava que a promise rejeitasse.");
}
