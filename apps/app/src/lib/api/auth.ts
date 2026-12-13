import { api } from "./client";
import { tokenStore } from "./token";
import type { DataEnvelope, TokenResponse, User } from "./types";

export interface RegisterInput {
  name: string;
  email: string;
  password: string;
  invitationToken?: string;
}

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

/** Cria a conta e dispara o e-mail de verificação. Não autentica. */
export async function register(input: RegisterInput): Promise<User> {
  const body: RegisterInput = { name: input.name, email: input.email, password: input.password };
  if (input.invitationToken) body.invitationToken = input.invitationToken;
  const response = await api.post<DataEnvelope<User>>("/api/auth/register", body, { auth: false });
  return response.data;
}

export function verifyEmail(token: string): Promise<void> {
  return api.post<void>("/api/auth/email/verify", { token }, { auth: false });
}

/** Resposta idêntica exista ou não a conta. */
export function resendVerification(email: string): Promise<void> {
  return api.post<void>("/api/auth/email/resend", { email }, { auth: false });
}

/** Resposta idêntica exista ou não a conta. */
export function forgotPassword(email: string): Promise<void> {
  return api.post<void>("/api/auth/password/forgot", { email }, { auth: false });
}

/** Invalida todas as sessões do usuário. */
export function resetPassword(token: string, password: string): Promise<void> {
  return api.post<void>("/api/auth/password/reset", { token, password }, { auth: false });
}
