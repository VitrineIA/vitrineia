import { api } from "./client";
import type { DataEnvelope, InvitationPreview, StoreMembership } from "./types";

/** Pré-visualização pública do convite. */
export async function getInvitationPreview(
  token: string,
  signal?: AbortSignal,
): Promise<InvitationPreview> {
  const res = await api.get<DataEnvelope<InvitationPreview>>(
    `/api/invitations/${encodeURIComponent(token)}`,
    { auth: false, signal },
  );
  return res.data;
}

/** Aceita o convite (usuário autenticado com o mesmo e-mail do convite). */
export async function acceptInvitation(token: string): Promise<StoreMembership> {
  const res = await api.post<DataEnvelope<StoreMembership>>(
    `/api/invitations/${encodeURIComponent(token)}/accept`,
  );
  return res.data;
}
