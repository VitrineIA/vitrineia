import { api } from "./client";
import type { Me } from "./types";

export function getMe(signal?: AbortSignal): Promise<Me> {
  return api.get<Me>("/api/me", { signal });
}

/** Troca ou define a senha. `currentPassword` só quando o usuário já tem senha. Encerra as outras sessões. */
export function changePassword(input: {
  currentPassword?: string;
  newPassword: string;
}): Promise<void> {
  const body: { currentPassword?: string; newPassword: string } = {
    newPassword: input.newPassword,
  };
  if (input.currentPassword) body.currentPassword = input.currentPassword;
  return api.post<void>("/api/me/password", body);
}

/** Recusado com `last_login_method` se o usuário não tiver senha. */
export function unlinkGoogle(): Promise<void> {
  return api.delete<void>("/api/me/google");
}
