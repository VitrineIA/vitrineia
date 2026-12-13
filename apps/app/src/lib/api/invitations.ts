import { api } from "./client";
import type { DataEnvelope, InvitationPreview, StoreMembership } from "./types";

/** Pré-visualização pública do convite. */
export async function getInvitationPreview(
  token: string,
  signal?: AbortSignal,
): Promise<InvitationPreview> {
  const response = await api.get<DataEnvelope<InvitationPreview>>(
    `/api/invitations/${encodeURIComponent(token)}`,
    { auth: false, signal },
  );
  return response.data;
}

/** Aceita o convite (usuário autenticado com o mesmo e-mail do convite). */
export async function acceptInvitation(token: string): Promise<StoreMembership> {
  const response = await api.post<DataEnvelope<StoreMembership>>(
    `/api/invitations/${encodeURIComponent(token)}/accept`,
  );
  return response.data;
}
