import type { Role } from "@/lib/api/types";

export const ROLE_LABELS: Record<Role, string> = {
  owner: "Proprietário",
  manager: "Gerente",
};

export const INVITATION_STATUS_LABELS = {
  pending: "Pendente",
  accepted: "Aceito",
  revoked: "Revogado",
  expired: "Expirado",
} as const;

/** Rótulos dos eventos de auditoria; códigos desconhecidos aparecem crus. */
export const AUDIT_ACTION_LABELS: Record<string, string> = {
  "auth.login_succeeded": "Login realizado",
  "auth.login_failed": "Falha de login",
  "auth.logout": "Logout",
  "auth.password_changed": "Senha alterada",
  "auth.password_reset": "Senha redefinida",
  "auth.password_reset_requested": "Redefinição de senha solicitada",
  "auth.email_verified": "E-mail confirmado",
  "auth.google_login": "Login com Google",
  "auth.google_linked": "Google vinculado",
  "auth.google_unlinked": "Google desvinculado",
  "member.invited": "Convite enviado",
  "member.invitation_resent": "Convite reenviado",
  "member.invitation_accepted": "Convite aceito",
  "member.invitation_revoked": "Convite revogado",
  "member.role_changed": "Papel alterado",
  "member.removed": "Membro removido",
  "member.left": "Membro saiu da loja",
  "store.created": "Loja criada",
};

export function auditActionLabel(action: string): string {
  return AUDIT_ACTION_LABELS[action] ?? action;
}

/** Mensagens do retorno do Google (`/auth/callback?status=error&reason=...`). */
export const GOOGLE_ERROR_MESSAGES: Record<string, { title: string; description: string }> = {
  google_denied: {
    title: "Acesso pelo Google cancelado",
    description: "Você não autorizou o acesso. Tente de novo ou entre com e-mail e senha.",
  },
  invalid_state: {
    title: "A sessão de login expirou",
    description: "Por segurança, o pedido de login não pôde ser confirmado. Tente entrar de novo.",
  },
  email_not_verified: {
    title: "E-mail do Google não verificado",
    description:
      "Sua conta Google não tem o e-mail verificado. Verifique no Google ou use e-mail e senha.",
  },
  google_account_in_use: {
    title: "Conta Google já vinculada",
    description: "Esta conta Google já está ligada a outro usuário da VitrineIA.",
  },
  invitation_email_mismatch: {
    title: "E-mail diferente do convite",
    description:
      "O e-mail da sua conta Google não é o e-mail convidado. Entre com a conta Google certa.",
  },
  not_found: {
    title: "Não encontramos o que você procurava",
    description:
      "A conta ou o convite ligado a este login não existe mais. Tente de novo ou peça um novo convite.",
  },
  provider_error: {
    title: "O Google não respondeu como esperado",
    description: "Tivemos um problema ao falar com o Google. Tente novamente em instantes.",
  },
};

export const GOOGLE_ERROR_FALLBACK = {
  title: "Não foi possível entrar com o Google",
  description: "Tente novamente ou entre com e-mail e senha.",
};
