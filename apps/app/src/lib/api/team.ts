import { api } from "./client";
import type { DataEnvelope, Invitation, Member, Role } from "./types";

const store = (storeId: string) => `/api/stores/${encodeURIComponent(storeId)}`;

export async function listMembers(storeId: string, signal?: AbortSignal): Promise<Member[]> {
  const res = await api.get<DataEnvelope<Member[]>>(`${store(storeId)}/members`, { signal });
  return res.data;
}

export async function changeMemberRole(
  storeId: string,
  userId: string,
  role: Role,
): Promise<Member> {
  const res = await api.patch<DataEnvelope<Member>>(
    `${store(storeId)}/members/${encodeURIComponent(userId)}`,
    { role },
  );
  return res.data;
}

export function removeMember(storeId: string, userId: string): Promise<void> {
  return api.delete<void>(`${store(storeId)}/members/${encodeURIComponent(userId)}`);
}

export function leaveStore(storeId: string): Promise<void> {
  return api.post<void>(`${store(storeId)}/leave`);
}

export async function listInvitations(
  storeId: string,
  signal?: AbortSignal,
): Promise<Invitation[]> {
  const res = await api.get<DataEnvelope<Invitation[]>>(`${store(storeId)}/invitations`, {
    signal,
  });
  return res.data;
}

export async function inviteMember(
  storeId: string,
  input: { email: string; role: Role },
): Promise<Invitation> {
  const res = await api.post<DataEnvelope<Invitation>>(`${store(storeId)}/invitations`, input);
  return res.data;
}

export function revokeInvitation(storeId: string, invitationId: string): Promise<void> {
  return api.delete<void>(`${store(storeId)}/invitations/${encodeURIComponent(invitationId)}`);
}

export async function resendInvitation(storeId: string, invitationId: string): Promise<Invitation> {
  const res = await api.post<DataEnvelope<Invitation>>(
    `${store(storeId)}/invitations/${encodeURIComponent(invitationId)}/resend`,
  );
  return res.data;
}
