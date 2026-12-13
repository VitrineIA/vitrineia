import { screen, waitFor } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";
import { GoogleCallback } from "@/components/auth/google-callback";
import { makeMe } from "@/test/fixtures";
import { navigation } from "@/test/navigation";
import { renderWithAuth } from "@/test/render";

describe("GoogleCallback", () => {
  it("sucesso: faz refresh e vai para o redirectTo ecoado", async () => {
    navigation.searchParams = new URLSearchParams({
      status: "success",
      intent: "login",
      redirectTo: "/convite/abc",
    });
    const refresh = vi.fn().mockResolvedValue(makeMe());
    renderWithAuth(<GoogleCallback />, { status: "loading", refresh });
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/convite/abc"));
    expect(refresh).toHaveBeenCalledTimes(1);
  });

  it("sucesso sem redirectTo usa o destino guardado antes de sair", async () => {
    window.localStorage.setItem("vitrineia.authRedirect", "/clientes");
    navigation.searchParams = new URLSearchParams({ status: "success", intent: "login" });
    renderWithAuth(<GoogleCallback />, { refresh: vi.fn().mockResolvedValue(makeMe()) });
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/clientes"));
    expect(window.localStorage.getItem("vitrineia.authRedirect")).toBeNull();
  });

  it("vínculo bem-sucedido volta para a conta", async () => {
    navigation.searchParams = new URLSearchParams({ status: "success", intent: "link" });
    renderWithAuth(<GoogleCallback />, { refresh: vi.fn().mockResolvedValue(makeMe()) });
    await waitFor(() =>
      expect(navigation.router.replace).toHaveBeenCalledWith("/configuracoes/conta"),
    );
  });

  it("bloqueia redirectTo externo", async () => {
    navigation.searchParams = new URLSearchParams({ status: "success", redirectTo: "//evil.com" });
    renderWithAuth(<GoogleCallback />, { refresh: vi.fn().mockResolvedValue(makeMe()) });
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/painel"));
  });

  it.each([
    ["google_denied", "Acesso pelo Google cancelado"],
    ["invalid_state", "A sessão de login expirou"],
    ["email_not_verified", "E-mail do Google não verificado"],
    ["google_account_in_use", "Conta Google já vinculada"],
    ["invitation_email_mismatch", "E-mail diferente do convite"],
    ["provider_error", "O Google não respondeu como esperado"],
    ["not_found", "Não encontramos o que você procurava"],
    ["algo_novo", "Não foi possível entrar com o Google"],
  ])("erro %s mostra mensagem amigável", (reason, title) => {
    navigation.searchParams = new URLSearchParams({ status: "error", reason, intent: "login" });
    const refresh = vi.fn();
    renderWithAuth(<GoogleCallback />, { refresh });
    expect(screen.getByText(title)).toBeInTheDocument();
    expect(refresh).not.toHaveBeenCalled();
  });

  it("sucesso sem sessão (cookie bloqueado) mostra erro", async () => {
    navigation.searchParams = new URLSearchParams({ status: "success" });
    renderWithAuth(<GoogleCallback />, { refresh: vi.fn().mockResolvedValue(null) });
    expect(await screen.findByText("Não encontramos sua sessão")).toBeInTheDocument();
  });
});
