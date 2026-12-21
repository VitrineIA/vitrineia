import { isApiError } from "@/lib/api/errors";

/** Mensagens em pt-BR por `error.code` do contrato (a mensagem da API é o fallback). */
export const ERROR_MESSAGES: Record<string, string> = {
  validation_failed: "Verifique os campos destacados.",
  unauthenticated: "Sua sessão expirou. Entre novamente.",
  invalid_credentials: "E-mail ou senha incorretos.",
  forbidden: "Você não tem permissão para esta ação.",
  not_found: "Não encontramos o que você procurava.",
  email_taken: "Já existe uma conta com este e-mail. Entre ou recupere a senha.",
  email_not_verified: "Confirme seu e-mail para continuar.",
  invalid_token: "Este link é inválido, expirou ou já foi usado.",
  too_many_requests: "Muitas tentativas. Aguarde alguns minutos e tente de novo.",
  last_owner: "A loja precisa de pelo menos um proprietário. Promova outra pessoa antes.",
  last_login_method:
    "O Google é seu único método de acesso. Defina uma senha antes de desvincular.",
  already_member: "Esta pessoa já faz parte da equipe.",
  invitation_pending:
    "Já existe um convite pendente para este e-mail. Reenvie pela lista de convites.",
  invitation_expired: "Este convite expirou. Peça um novo convite a quem convidou você.",
  invitation_not_pending: "Este convite não está mais disponível (já foi aceito ou revogado).",
  invitation_email_mismatch: "Este convite foi enviado para outro e-mail.",
  integration_not_configured: "A conexão com a Nuvemshop ainda não está disponível.",
  invalid_state: "O pedido de conexão expirou ou já foi usado. Comece de novo.",
  authorization_failed: "A Nuvemshop não confirmou a autorização. Tente conectar de novo.",
  missing_scopes:
    "Para funcionar, a VitrineIA precisa ler clientes, pedidos e produtos. Conecte de novo e aceite as permissões.",
  external_store_in_use:
    "Esta loja da Nuvemshop já está conectada a outra loja da VitrineIA. Desconecte lá primeiro.",
  different_external_store:
    "Esta loja já tem dados de outra loja da Nuvemshop. Reconecte a mesma loja ou crie uma nova loja na VitrineIA.",
  not_connected: "A loja não está conectada à Nuvemshop.",
  internal_error: "Algo deu errado do nosso lado. Tente novamente em instantes.",
  network_error: "Não foi possível falar com a VitrineIA. Verifique sua conexão e tente de novo.",
};

export function errorMessage(error: unknown, overrides: Record<string, string> = {}): string {
  if (isApiError(error)) {
    return overrides[error.code] ?? ERROR_MESSAGES[error.code] ?? error.message;
  }
  return "Algo deu errado. Tente novamente.";
}
