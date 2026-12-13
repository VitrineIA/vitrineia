/**
 * Access token em memória (ADR 0005). Nunca persista em localStorage/sessionStorage/cookie.
 * Ao recarregar a página, o token some e o app faz um refresh silencioso via cookie HttpOnly.
 */
let accessToken: string | null = null;

export const tokenStore = {
  get(): string | null {
    return accessToken;
  },
  set(token: string | null): void {
    accessToken = token;
  },
  clear(): void {
    accessToken = null;
  },
};
