import { api } from "./client";
import type { GoogleIntent } from "./types";

export interface GoogleUrlInput {
  intent?: GoogleIntent;
  invitationToken?: string;
  /** Caminho relativo do front para onde voltar após o callback. */
  redirectTo?: string;
}

/**
 * URL de autorização do Google. `intent=login` é público; `intent=link` exige Bearer
 * (vincula o Google à conta atual).
 */
export async function getGoogleAuthUrl(input: GoogleUrlInput = {}): Promise<string> {
  const intent = input.intent ?? "login";
  const body: Record<string, string> = { intent };
  if (input.invitationToken) body.invitationToken = input.invitationToken;
  if (input.redirectTo) body.redirectTo = input.redirectTo;
  const response = await api.post<{ url: string }>("/api/auth/google/url", body, {
    auth: intent === "link",
  });
  return response.url;
}
