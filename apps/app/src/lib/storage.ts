/**
 * Preferências não sensíveis do navegador (ex.: loja ativa).
 * Nunca guarde tokens aqui: o access token vive só em memória (ADR 0005).
 */
const PREFIX = "vitrineia.";

function storage(): Storage | null {
  try {
    // eslint-disable-next-line no-restricted-properties -- único ponto de acesso permitido
    return typeof window === "undefined" ? null : window.localStorage;
  } catch {
    return null;
  }
}

export const preferences = {
  get(key: string): string | null {
    return storage()?.getItem(PREFIX + key) ?? null;
  },
  set(key: string, value: string | null): void {
    const browserStorage = storage();
    if (!browserStorage) return;
    if (value === null) browserStorage.removeItem(PREFIX + key);
    else browserStorage.setItem(PREFIX + key, value);
  },
};

export const ACTIVE_STORE_KEY = "activeStoreId";
/** Destino após o retorno do Google (caminho relativo, não sensível). */
export const AUTH_REDIRECT_KEY = "authRedirect";
