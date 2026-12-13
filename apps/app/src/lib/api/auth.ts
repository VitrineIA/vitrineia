import { api } from "./client";
import { tokenStore } from "./token";
import type { TokenResponse } from "./types";

export async function login(email: string, password: string): Promise<TokenResponse> {
  const data = await api.post<TokenResponse>(
    "/api/auth/login",
    { email, password },
    { auth: false },
  );
  tokenStore.set(data.accessToken);
  return data;
}

/** Revoga o refresh token atual (cookie). `allDevices` exige access token válido. */
export async function logout(allDevices = false): Promise<void> {
  try {
    await api.post<void>("/api/auth/logout", { allDevices }, { auth: allDevices });
  } finally {
    tokenStore.clear();
  }
}
