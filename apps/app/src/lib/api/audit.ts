import { api } from "./client";
import type { AuditEvent, Paginated } from "./types";

export function listAuditEvents(
  storeId: string,
  params: { page?: number; perPage?: number } = {},
  signal?: AbortSignal,
): Promise<Paginated<AuditEvent>> {
  return api.get<Paginated<AuditEvent>>(`/api/stores/${encodeURIComponent(storeId)}/audit-events`, {
    query: { page: params.page ?? 1, perPage: params.perPage ?? 20 },
    signal,
  });
}
