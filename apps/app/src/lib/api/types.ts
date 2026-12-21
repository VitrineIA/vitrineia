/**
 * Tipos do contrato da API (`docs/api/openapi.yaml`, fonte da verdade).
 * Mudou o contrato? Atualize aqui no mesmo PR.
 */

export type Role = "owner" | "manager";

export const PERMISSIONS = [
  "store.view",
  "store.update",
  "store.delete",
  "member.view",
  "member.invite.manager",
  "member.invite.owner",
  "member.role.change",
  "member.remove.manager",
  "member.remove.owner",
  "billing.manage",
  "audit.view",
  "integration.manage",
  "campaign.view",
  "campaign.execute",
  "analysis.view",
  "club.manage",
] as const;

export type Permission = (typeof PERMISSIONS)[number];

export interface User {
  id: string;
  name: string;
  email: string;
  emailVerified: boolean;
  hasPassword: boolean;
  googleLinked: boolean;
  createdAt: string;
}

export interface TokenResponse {
  accessToken: string;
  tokenType: string;
  expiresIn: number;
}

export interface StoreMembership {
  storeId: string;
  storeName: string;
  storeSlug: string;
  role: Role;
  permissions: Permission[];
}

export interface Me {
  user: User;
  stores: StoreMembership[];
}

export interface Store {
  id: string;
  name: string;
  slug: string;
  createdAt: string;
}

export interface Member {
  userId: string;
  name: string;
  email: string;
  role: Role;
  joinedAt: string;
}

export type InvitationStatus = "pending" | "accepted" | "revoked" | "expired";

export interface Invitation {
  id: string;
  email: string;
  role: Role;
  status: InvitationStatus;
  invitedBy: string;
  expiresAt: string;
  createdAt: string;
}

export interface InvitationPreview {
  storeName: string;
  email: string;
  role: Role;
  status: InvitationStatus;
  expiresAt: string;
  /** Indica se o front deve mostrar login ou cadastro. */
  accountExists: boolean;
}

export interface AuditEvent {
  id: string;
  action: string;
  actorId: string | null;
  targetId: string | null;
  metadata: Record<string, unknown>;
  ip: string | null;
  userAgent: string | null;
  occurredAt: string;
}

export interface PageMeta {
  page: number;
  perPage: number;
  total: number;
}

export interface Health {
  status: string;
  database: string;
  runtime: string;
}

export type ConnectionStatus =
  "not_connected" | "connected" | "importing" | "synchronized" | "failed" | "disconnected";

export type ConnectionFailureReason =
  "access_revoked" | "payment_required" | "provider_unavailable";

export interface StoreConnection {
  status: ConnectionStatus;
  failureReason: ConnectionFailureReason | null;
  disconnectReason: "merchant" | "uninstalled" | null;
  externalStore: { id: string; name: string; url: string | null } | null;
  /** Import progress, 0 to 100. Null when nothing is being imported. */
  progress: number | null;
  counts: { customers: number; products: number; orders: number };
  connectedAt: string | null;
  lastSynchronizedAt: string | null;
}

/** A shopper asked for a copy of their data; the merchant answers. */
export interface CustomerDataRequest {
  id: string;
  customerId: string;
  requestedAt: string;
}

/** Códigos estáveis de `error.code` listados no contrato. */
export type ApiErrorCode =
  | "validation_failed"
  | "unauthenticated"
  | "invalid_credentials"
  | "forbidden"
  | "not_found"
  | "email_taken"
  | "email_not_verified"
  | "invalid_token"
  | "too_many_requests"
  | "last_owner"
  | "last_login_method"
  | "already_member"
  | "invitation_pending"
  | "invitation_expired"
  | "invitation_not_pending"
  | "invitation_email_mismatch"
  | "integration_not_configured"
  | "invalid_state"
  | "authorization_failed"
  | "missing_scopes"
  | "external_store_in_use"
  | "different_external_store"
  | "not_connected"
  | "internal_error";

/** Códigos gerados pelo próprio cliente (falha de rede, resposta fora do formato). */
export type ClientErrorCode = "network_error" | "unknown_error";

export interface ErrorBody {
  error: {
    code: ApiErrorCode | (string & {});
    message: string;
    details?: Record<string, string[]>;
  };
}

/** Envelope `{ data: T }` usado pela maioria das respostas. */
export interface DataEnvelope<T> {
  data: T;
}

export interface Paginated<T> {
  data: T[];
  meta: PageMeta;
}

export type GoogleIntent = "login" | "link";

export type GoogleCallbackReason =
  | "google_denied"
  | "invalid_state"
  | "email_not_verified"
  | "google_account_in_use"
  | "invitation_email_mismatch"
  | "provider_error"
  | "not_found";
