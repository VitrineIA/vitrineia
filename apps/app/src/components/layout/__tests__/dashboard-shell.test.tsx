import { render, screen, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { DashboardShell } from "@/components/layout/dashboard-shell";
import { MockAuthProvider } from "@/lib/auth/auth-provider";
import { jsonResponse, mockApi } from "@/test/http";
import { makeStore, makeUser, MANAGER_PERMISSIONS } from "@/test/fixtures";
import { navigation } from "@/test/navigation";

function renderShell(value: Parameters<typeof MockAuthProvider>[0]["value"] = {}) {
  return render(
    <MockAuthProvider value={{ user: makeUser(), stores: [makeStore()], ...value }}>
      <DashboardShell>
        <p>conteúdo da página</p>
      </DashboardShell>
    </MockAuthProvider>,
  );
}

describe("DashboardShell", () => {
  beforeEach(() => {
    navigation.reset();
    mockApi({
      "GET /health": () => jsonResponse({ status: "ok", database: "ok", runtime: "swoole" }),
    });
  });

  it("mostra a navegação principal com todos os produtos", () => {
    renderShell();
    const nav = screen.getByRole("navigation", { name: "Navegação principal" });
    for (const label of [
      "Visão geral",
      "Clientes",
      "Oportunidades",
      "Campanhas",
      "Resultados",
      "Intelligence",
      "Club",
      "Configurações",
    ]) {
      expect(within(nav).getByRole("link", { name: label })).toBeInTheDocument();
    }
    expect(screen.getByText("conteúdo da página")).toBeInTheDocument();
  });

  it("marca a rota ativa e abre o submenu de Configurações", () => {
    navigation.pathname = "/configuracoes/equipe";
    renderShell();
    const nav = screen.getByRole("navigation", { name: "Navegação principal" });
    expect(within(nav).getByRole("link", { name: "Equipe" })).toHaveAttribute(
      "aria-current",
      "page",
    );
    expect(within(nav).getByRole("link", { name: "Conta" })).toBeInTheDocument();
    expect(within(nav).getByRole("link", { name: "Segurança e auditoria" })).toBeInTheDocument();
  });

  it("mostra o status da API a partir do /health", async () => {
    renderShell();
    expect(await screen.findByText("API online")).toBeInTheDocument();
  });

  it("mostra API indisponível quando o /health falha", async () => {
    mockApi({ "GET /health": () => new Response(null, { status: 503 }) });
    renderShell();
    expect(await screen.findByText("API indisponível")).toBeInTheDocument();
  });

  it("troca a loja ativa pelo seletor", async () => {
    const setActiveStore = vi.fn();
    const firstStore = makeStore();
    const secondStore = makeStore({
      storeId: "33333333-3333-4333-8333-333333333333",
      storeName: "Outra Loja",
      role: "manager",
      permissions: MANAGER_PERMISSIONS,
    });
    renderShell({ stores: [firstStore, secondStore], activeStore: firstStore, setActiveStore });

    await userEvent.click(screen.getByRole("button", { name: /Loja ativa: Loja da Ana/ }));
    await userEvent.click(await screen.findByRole("menuitem", { name: /Outra Loja/ }));
    expect(setActiveStore).toHaveBeenCalledWith(secondStore.storeId);
  });

  it("oferece criar loja quando o usuário não tem nenhuma", () => {
    renderShell({ stores: [], activeStore: null });
    expect(screen.getByRole("link", { name: /Criar loja/ })).toHaveAttribute("href", "/lojas/nova");
  });

  it("abre o menu lateral no mobile", async () => {
    renderShell();
    await userEvent.click(screen.getByRole("button", { name: "Abrir menu" }));
    const drawer = await screen.findByRole("dialog");
    expect(within(drawer).getByRole("link", { name: "Campanhas" })).toBeInTheDocument();
  });

  it("faz logout pelo menu do usuário e volta ao login", async () => {
    const logout = vi.fn().mockResolvedValue(undefined);
    renderShell({ logout });
    await userEvent.click(screen.getByRole("button", { name: /Menu do usuário/ }));
    await userEvent.click(await screen.findByRole("menuitem", { name: "Sair" }));
    expect(logout).toHaveBeenCalled();
    await vi.waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/login"));
  });
});
