import type { Me, Permission, StoreMembership, User } from "@/lib/api/types";

export const OWNER_PERMISSIONS: Permission[] = [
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
];

export const MANAGER_PERMISSIONS: Permission[] = [
  "store.view",
  "member.view",
  "member.invite.manager",
  "member.remove.manager",
  "integration.manage",
  "campaign.view",
  "campaign.execute",
  "analysis.view",
  "club.manage",
];

export function makeUser(overrides: Partial<User> = {}): User {
  return {
    id: "11111111-1111-4111-8111-111111111111",
    name: "Ana Souza",
    email: "ana@loja.com",
    emailVerified: true,
    hasPassword: true,
    googleLinked: false,
    createdAt: "2026-12-01T12:00:00Z",
    ...overrides,
  };
}

export function makeStore(overrides: Partial<StoreMembership> = {}): StoreMembership {
  return {
    storeId: "22222222-2222-4222-8222-222222222222",
    storeName: "Loja da Ana",
    storeSlug: "loja-da-ana",
    role: "owner",
    permissions: OWNER_PERMISSIONS,
    ...overrides,
  };
}

export function makeMe(overrides: Partial<Me> = {}): Me {
  return { user: makeUser(), stores: [makeStore()], ...overrides };
}
