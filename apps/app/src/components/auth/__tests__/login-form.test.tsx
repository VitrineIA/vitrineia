import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { LoginForm } from "@/components/auth/login-form";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import { makeMe } from "@/test/fixtures";
import { callsTo, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";
import { renderWithRealAuth } from "@/test/render";

const token = { accessToken: "tok", tokenType: "Bearer", expiresIn: 900 };

describe("LoginForm", () => {
  beforeEach(() => __resetClientForTests());

  function setup(routes: Parameters<typeof mockApi>[0] = {}) {
    const fetch = mockApi({
      "POST /api/auth/refresh": () => errorResponse(401, "unauthenticated"),
      ...routes,
    });
    renderWithRealAuth(<LoginForm />);
    return fetch;
  }

  it("valida os campos no cliente antes de chamar a API", async () => {
    const fetch = setup();
    await userEvent.click(screen.getByRole("button", { name: "Entrar" }));
    expect(await screen.findByText("Informe seu e-mail.")).toBeInTheDocument();
    expect(screen.getByText("Informe sua senha.")).toBeInTheDocument();
    expect(screen.getByLabelText("E-mail")).toHaveAttribute("aria-invalid", "true");
    expect(callsTo(fetch, "POST /api/auth/login")).toHaveLength(0);
  });

  it("entra, carrega /api/me e vai para o redirectTo", async () => {
    navigation.searchParams = new URLSearchParams({ redirectTo: "/configuracoes/equipe" });
    const fetch = setup({
      "POST /api/auth/login": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe()),
    });
    await userEvent.type(screen.getByLabelText("E-mail"), "ana@loja.com");
    await userEvent.type(screen.getByLabelText("Senha"), "segredo123");
    await userEvent.click(screen.getByRole("button", { name: "Entrar" }));

    await waitFor(() =>
      expect(navigation.router.replace).toHaveBeenCalledWith("/configuracoes/equipe"),
    );
    const body = JSON.parse(String(callsTo(fetch, "POST /api/auth/login")[0]![1]!.body));
    expect(body).toEqual({ email: "ana@loja.com", password: "segredo123" });
    expect(tokenStore.get()).toBe("tok");
  });

  it("ignora redirectTo externo", async () => {
    navigation.searchParams = new URLSearchParams({ redirectTo: "https://evil.com" });
    setup({
      "POST /api/auth/login": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe()),
    });
    await userEvent.type(screen.getByLabelText("E-mail"), "ana@loja.com");
    await userEvent.type(screen.getByLabelText("Senha"), "segredo123");
    await userEvent.click(screen.getByRole("button", { name: "Entrar" }));
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/painel"));
  });

  it("mostra erro de credenciais inválidas", async () => {
    setup({
      "POST /api/auth/login": () =>
        errorResponse(401, "invalid_credentials", "Invalid credentials."),
    });
    await userEvent.type(screen.getByLabelText("E-mail"), "ana@loja.com");
    await userEvent.type(screen.getByLabelText("Senha"), "errada");
    await userEvent.click(screen.getByRole("button", { name: "Entrar" }));
    expect(await screen.findByText("E-mail ou senha incorretos.")).toBeInTheDocument();
    expect(navigation.router.replace).not.toHaveBeenCalled();
  });

  it("mostra aviso de muitas tentativas", async () => {
    setup({ "POST /api/auth/login": () => errorResponse(429, "too_many_requests", "Slow down") });
    await userEvent.type(screen.getByLabelText("E-mail"), "ana@loja.com");
    await userEvent.type(screen.getByLabelText("Senha"), "x");
    await userEvent.click(screen.getByRole("button", { name: "Entrar" }));
    expect(await screen.findByText(/Muitas tentativas/)).toBeInTheDocument();
  });

  it("Entrar com Google pede a URL e redireciona o navegador", async () => {
    const assign = vi.fn();
    vi.stubGlobal("location", { ...window.location, assign });
    navigation.searchParams = new URLSearchParams({ redirectTo: "/club" });
    const fetch = setup({
      "POST /api/auth/google/url": () =>
        jsonResponse({ url: "https://accounts.google.com/o/oauth2?x=1" }),
    });
    await userEvent.click(screen.getByRole("button", { name: "Entrar com Google" }));
    await waitFor(() =>
      expect(assign).toHaveBeenCalledWith("https://accounts.google.com/o/oauth2?x=1"),
    );
    const init = callsTo(fetch, "POST /api/auth/google/url")[0]![1]!;
    expect(JSON.parse(String(init.body))).toEqual({ intent: "login", redirectTo: "/club" });
    expect((init.headers as Record<string, string>).Authorization).toBeUndefined();
  });

  it("tem links para cadastro e esqueci a senha", () => {
    setup();
    expect(screen.getByRole("link", { name: "Criar conta" })).toHaveAttribute("href", "/cadastro");
    expect(screen.getByRole("link", { name: "Esqueci a senha" })).toHaveAttribute(
      "href",
      "/esqueci-senha",
    );
  });

  it("mostra o aviso de senha redefinida", () => {
    navigation.searchParams = new URLSearchParams({ aviso: "senha-redefinida" });
    setup();
    expect(screen.getByText("Senha redefinida.")).toBeInTheDocument();
  });
});
