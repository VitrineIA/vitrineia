"use client";

import * as React from "react";
import * as authApi from "@/lib/api/auth";
import { onUnauthenticated, refreshAccessToken } from "@/lib/api/client";
import { getMe } from "@/lib/api/me";
import { tokenStore } from "@/lib/api/token";
import type { Me, Permission, StoreMembership, User } from "@/lib/api/types";
import { ACTIVE_STORE_KEY, preferences } from "@/lib/storage";

export type AuthStatus = "loading" | "authenticated" | "unauthenticated";

export interface AuthContextValue {
  status: AuthStatus;
  user: User | null;
  stores: StoreMembership[];
  activeStore: StoreMembership | null;
  setActiveStore: (storeId: string) => void;
  /** Permissão na loja ativa, vinda de `/api/me`. Só esconde UI: o backend é a autoridade. */
  can: (permission: Permission) => boolean;
  login: (email: string, password: string) => Promise<Me>;
  logout: (options?: { allDevices?: boolean }) => Promise<void>;
  /** Refresh silencioso + recarrega `/api/me`. Retorna `null` se não houver sessão. */
  refresh: () => Promise<Me | null>;
  /** Recarrega `/api/me` (ex.: após criar loja ou aceitar convite). */
  reloadMe: () => Promise<Me | null>;
}

const AuthContext = React.createContext<AuthContextValue | null>(null);

function pickActiveStore(stores: StoreMembership[], preferred: string | null): string | null {
  if (preferred && stores.some((store) => store.storeId === preferred)) return preferred;
  return stores[0]?.storeId ?? null;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [status, setStatus] = React.useState<AuthStatus>("loading");
  const [me, setMe] = React.useState<Me | null>(null);
  const [activeStoreId, setActiveStoreId] = React.useState<string | null>(null);

  const applyMe = React.useCallback((next: Me | null) => {
    setMe(next);
    if (next) {
      const id = pickActiveStore(next.stores, preferences.get(ACTIVE_STORE_KEY));
      setActiveStoreId(id);
      preferences.set(ACTIVE_STORE_KEY, id);
      setStatus("authenticated");
    } else {
      setActiveStoreId(null);
      setStatus("unauthenticated");
    }
  }, []);

  const reloadMe = React.useCallback(async (): Promise<Me | null> => {
    try {
      const next = await getMe();
      applyMe(next);
      return next;
    } catch {
      tokenStore.clear();
      applyMe(null);
      return null;
    }
  }, [applyMe]);

  const refresh = React.useCallback(async (): Promise<Me | null> => {
    const token = await refreshAccessToken();
    if (!token) {
      applyMe(null);
      return null;
    }
    return reloadMe();
  }, [applyMe, reloadMe]);

  // Ao carregar o app: refresh silencioso via cookie HttpOnly (o token em memória some no reload).
  // Single-flight no cliente garante um único POST /api/auth/refresh mesmo com o StrictMode.
  React.useEffect(() => {
    let cancelled = false;
    refreshAccessToken()
      .then((token) => (token ? getMe() : null))
      .then((next) => {
        if (!cancelled) applyMe(next);
      })
      .catch(() => {
        if (!cancelled) applyMe(null);
      });
    return () => {
      cancelled = true;
    };
  }, [applyMe]);

  React.useEffect(() => onUnauthenticated(() => applyMe(null)), [applyMe]);

  const login = React.useCallback(
    async (email: string, password: string): Promise<Me> => {
      await authApi.login(email, password);
      const next = await getMe();
      applyMe(next);
      return next;
    },
    [applyMe],
  );

  const logout = React.useCallback(
    async (options?: { allDevices?: boolean }) => {
      try {
        await authApi.logout(options?.allDevices ?? false);
      } catch {
        // Mesmo se a API falhar, a sessão local é encerrada.
      } finally {
        applyMe(null);
      }
    },
    [applyMe],
  );

  const setActiveStore = React.useCallback((storeId: string) => {
    setActiveStoreId(storeId);
    preferences.set(ACTIVE_STORE_KEY, storeId);
  }, []);

  const stores = React.useMemo(() => me?.stores ?? [], [me]);
  const activeStore = React.useMemo(
    () => stores.find((store) => store.storeId === activeStoreId) ?? null,
    [stores, activeStoreId],
  );
  const can = React.useCallback(
    (permission: Permission) => activeStore?.permissions.includes(permission) ?? false,
    [activeStore],
  );

  const value = React.useMemo<AuthContextValue>(
    () => ({
      status,
      user: me?.user ?? null,
      stores,
      activeStore,
      setActiveStore,
      can,
      login,
      logout,
      refresh,
      reloadMe,
    }),
    [status, me, stores, activeStore, setActiveStore, can, login, logout, refresh, reloadMe],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const context = React.useContext(AuthContext);
  if (!context) throw new Error("useAuth precisa estar dentro de <AuthProvider>.");
  return context;
}

/** Atalho para checagens de permissão na loja ativa. */
export function usePermissions(): Pick<AuthContextValue, "can" | "activeStore"> {
  const { can, activeStore } = useAuth();
  return { can, activeStore };
}

/** Provider de teste: injeta um estado de auth pronto, sem rede. */
export function MockAuthProvider({
  value,
  children,
}: {
  value: Partial<AuthContextValue>;
  children: React.ReactNode;
}) {
  const stores = value.stores ?? [];
  const activeStore = value.activeStore === undefined ? (stores[0] ?? null) : value.activeStore;
  const full: AuthContextValue = {
    status: "authenticated",
    user: null,
    stores,
    activeStore,
    setActiveStore: () => {},
    can: (permission) => activeStore?.permissions.includes(permission) ?? false,
    login: async () => {
      throw new Error("login não mockado");
    },
    logout: async () => {},
    refresh: async () => null,
    reloadMe: async () => null,
    ...value,
  };
  return <AuthContext.Provider value={full}>{children}</AuthContext.Provider>;
}
