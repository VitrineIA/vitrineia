import { ApiError, networkError, parseErrorResponse } from "./errors";
import { tokenStore } from "./token";
import type { TokenResponse } from "./types";

export const DEFAULT_API_URL = "http://localhost:8000";

export function apiBaseUrl(): string {
  const url = process.env.NEXT_PUBLIC_API_URL || DEFAULT_API_URL;
  return url.replace(/\/+$/, "");
}

export type QueryValue = string | number | boolean | null | undefined;

export interface RequestOptions {
  method?: "GET" | "POST" | "PATCH" | "PUT" | "DELETE";
  /** Corpo serializado como JSON. */
  body?: unknown;
  query?: Record<string, QueryValue>;
  /**
   * Envia o Bearer e, em 401 `unauthenticated`, tenta um refresh silencioso e repete a chamada uma vez.
   * Use `false` em rotas públicas (login, cadastro, convite...). Padrão: `true`.
   */
  auth?: boolean;
  signal?: AbortSignal;
  headers?: Record<string, string>;
}

type UnauthenticatedListener = () => void;
const unauthenticatedListeners = new Set<UnauthenticatedListener>();

/** Avisado quando a sessão acabou de vez (refresh falhou). O `AuthProvider` usa para deslogar. */
export function onUnauthenticated(listener: UnauthenticatedListener): () => void {
  unauthenticatedListeners.add(listener);
  return () => unauthenticatedListeners.delete(listener);
}

function notifyUnauthenticated(): void {
  unauthenticatedListeners.forEach((listener) => listener());
}

function buildUrl(path: string, query?: Record<string, QueryValue>): string {
  const url = new URL(apiBaseUrl() + (path.startsWith("/") ? path : `/${path}`));
  if (query) {
    for (const [key, value] of Object.entries(query)) {
      if (value !== undefined && value !== null) url.searchParams.set(key, String(value));
    }
  }
  return url.toString();
}

async function send(
  path: string,
  options: RequestOptions,
  token: string | null,
): Promise<Response> {
  const headers: Record<string, string> = { Accept: "application/json", ...options.headers };
  let body: string | undefined;
  if (options.body !== undefined) {
    headers["Content-Type"] = "application/json";
    body = JSON.stringify(options.body);
  }
  if (token) headers.Authorization = `Bearer ${token}`;
  try {
    return await fetch(buildUrl(path, options.query), {
      method: options.method ?? "GET",
      headers,
      body,
      credentials: "include",
      signal: options.signal,
    });
  } catch (error) {
    if (error instanceof DOMException && error.name === "AbortError") throw error;
    throw networkError();
  }
}

async function parseBody<T>(response: Response): Promise<T> {
  if (response.status === 204) return undefined as T;
  const text = await response.text();
  if (!text) return undefined as T;
  try {
    return JSON.parse(text) as T;
  } catch {
    throw new ApiError(response.status, "unknown_error", "Resposta inválida da API.");
  }
}

// ---------------------------------------------------------------------------
// Refresh silencioso (single-flight)
// ---------------------------------------------------------------------------

let refreshInFlight: Promise<string | null> | null = null;

async function doRefresh(): Promise<string | null> {
  let response: Response;
  try {
    // CSRF (ADR 0005): a rota de refresh só aceita POST com Content-Type JSON.
    response = await send("/api/auth/refresh", { method: "POST", body: {} }, null);
  } catch {
    // Falha de rede não derruba a sessão: mantém o token atual (se houver) e deixa a chamada falhar.
    return null;
  }
  if (!response.ok) {
    tokenStore.clear();
    return null;
  }
  const data = await parseBody<TokenResponse>(response);
  tokenStore.set(data?.accessToken ?? null);
  return tokenStore.get();
}

async function withCrossTabLock(refresh: () => Promise<string | null>): Promise<string | null> {
  // O refresh token é rotativo e reuso revoga a família inteira; entre abas, serializamos via Web Locks
  // para que uma aba nunca envie um cookie que outra acabou de rotacionar.
  const locks = typeof navigator !== "undefined" ? navigator.locks : undefined;
  if (locks?.request) {
    return locks.request("vitrineia-auth-refresh", refresh);
  }
  return refresh();
}

/**
 * Troca o cookie de refresh (HttpOnly) por um novo access token.
 * Chamadas concorrentes compartilham a mesma requisição (single-flight).
 * Retorna o novo token ou `null` se não houver sessão.
 */
export function refreshAccessToken(): Promise<string | null> {
  if (!refreshInFlight) {
    refreshInFlight = withCrossTabLock(doRefresh).finally(() => {
      refreshInFlight = null;
    });
  }
  return refreshInFlight;
}

// ---------------------------------------------------------------------------
// Requisição principal
// ---------------------------------------------------------------------------

/**
 * Faz uma chamada à API. Sempre usa `credentials: 'include'`, envia o Bearer em memória e,
 * se o access token expirou (401 `unauthenticated`), faz refresh e repete a chamada uma única vez.
 * Erros viram `ApiError` com `code`, `message` e `details` do contrato.
 */
export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const useAuth = options.auth ?? true;
  const token = useAuth ? tokenStore.get() : null;
  let response = await send(path, options, token);

  if (response.status === 401 && useAuth) {
    const error = await parseErrorResponse(response);
    // Só tenta refresh quando a sessão é o problema; `invalid_credentials` (ex.: senha atual errada) não.
    if (error.code !== "unauthenticated") throw error;
    const fresh = await refreshAccessToken();
    if (!fresh) {
      notifyUnauthenticated();
      throw error;
    }
    response = await send(path, options, fresh);
    if (response.status === 401) {
      const retryError = await parseErrorResponse(response);
      if (retryError.code === "unauthenticated") {
        tokenStore.clear();
        notifyUnauthenticated();
      }
      throw retryError;
    }
  }

  if (!response.ok) throw await parseErrorResponse(response);
  return parseBody<T>(response);
}

export const api = {
  get: <T>(path: string, options?: Omit<RequestOptions, "method" | "body">) =>
    apiRequest<T>(path, { ...options, method: "GET" }),
  post: <T>(path: string, body?: unknown, options?: Omit<RequestOptions, "method" | "body">) =>
    apiRequest<T>(path, { ...options, method: "POST", body }),
  patch: <T>(path: string, body?: unknown, options?: Omit<RequestOptions, "method" | "body">) =>
    apiRequest<T>(path, { ...options, method: "PATCH", body }),
  delete: <T = void>(path: string, options?: Omit<RequestOptions, "method">) =>
    apiRequest<T>(path, { ...options, method: "DELETE" }),
};

/** Só para testes: zera o estado do módulo. */
export function __resetClientForTests(): void {
  refreshInFlight = null;
  tokenStore.clear();
  unauthenticatedListeners.clear();
}
