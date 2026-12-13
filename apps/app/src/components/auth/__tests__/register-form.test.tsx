import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it } from "vitest";
import { RegisterForm } from "@/components/auth/register-form";
import { __resetClientForTests } from "@/lib/api/client";
import { makeUser } from "@/test/fixtures";
import { callsTo, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";
import { renderWithRealAuth } from "@/test/render";

async function fill(values: {
  name?: string;
  email?: string;
  password?: string;
  confirm?: string;
}) {
  if (values.name) await userEvent.type(screen.getByLabelText("Nome"), values.name);
  if (values.email) await userEvent.type(screen.getByLabelText("E-mail"), values.email);
  if (values.password) await userEvent.type(screen.getByLabelText("Senha"), values.password);
  if (values.confirm)
    await userEvent.type(screen.getByLabelText("Confirme a senha"), values.confirm);
}

describe("RegisterForm", () => {
  beforeEach(() => __resetClientForTests());

  function setup(routes: Parameters<typeof mockApi>[0] = {}) {
    const fetch = mockApi({
      "POST /api/auth/refresh": () => errorResponse(401, "unauthenticated"),
      ...routes,
    });
    renderWithRealAuth(<RegisterForm />);
    return fetch;
  }

  it("valida senha curta e confirmação diferente", async () => {
    const fetch = setup();
    await fill({ name: "Ana", email: "ana@loja.com", password: "123", confirm: "456" });
    await userEvent.click(screen.getByRole("button", { name: "Criar conta" }));
    expect(
      await screen.findByText("A senha precisa ter pelo menos 8 caracteres."),
    ).toBeInTheDocument();
    expect(screen.getByText("As senhas não conferem.")).toBeInTheDocument();
    expect(callsTo(fetch, "POST /api/auth/register")).toHaveLength(0);
  });

  it("cria a conta e leva para a tela de verificar e-mail", async () => {
    const fetch = setup({
      "POST /api/auth/register": () =>
        jsonResponse({ data: makeUser({ emailVerified: false }) }, 201),
    });
    await fill({
      name: "Ana Souza",
      email: "ana@loja.com",
      password: "segredo123",
      confirm: "segredo123",
    });
    await userEvent.click(screen.getByRole("button", { name: "Criar conta" }));
    await waitFor(() =>
      expect(navigation.router.push).toHaveBeenCalledWith("/verificar-email?email=ana%40loja.com"),
    );
    expect(JSON.parse(String(callsTo(fetch, "POST /api/auth/register")[0]![1]!.body))).toEqual({
      name: "Ana Souza",
      email: "ana@loja.com",
      password: "segredo123",
    });
  });

  it("envia o invitationToken do convite", async () => {
    navigation.searchParams = new URLSearchParams({
      invitationToken: "inv-123",
      email: "ana@loja.com",
    });
    const fetch = setup({
      "POST /api/auth/register": () => jsonResponse({ data: makeUser() }, 201),
    });
    expect(screen.getByLabelText("E-mail")).toHaveValue("ana@loja.com");
    await fill({ name: "Ana", password: "segredo123", confirm: "segredo123" });
    await userEvent.click(screen.getByRole("button", { name: "Criar conta" }));
    await waitFor(() => expect(callsTo(fetch, "POST /api/auth/register")).toHaveLength(1));
    expect(
      JSON.parse(String(callsTo(fetch, "POST /api/auth/register")[0]![1]!.body)),
    ).toMatchObject({
      invitationToken: "inv-123",
    });
    await waitFor(() =>
      expect(navigation.router.push).toHaveBeenCalledWith(
        "/verificar-email?email=ana%40loja.com&redirectTo=%2Fconvite%2Finv-123",
      ),
    );
  });

  it("mostra os erros por campo do 422 (error.details)", async () => {
    setup({
      "POST /api/auth/register": () =>
        errorResponse(422, "validation_failed", "Dados inválidos.", {
          password: ["Esta senha apareceu em vazamentos. Escolha outra."],
        }),
    });
    await fill({ name: "Ana", email: "ana@loja.com", password: "password1", confirm: "password1" });
    await userEvent.click(screen.getByRole("button", { name: "Criar conta" }));
    expect(
      await screen.findByText("Esta senha apareceu em vazamentos. Escolha outra."),
    ).toBeInTheDocument();
    expect(screen.getByLabelText("Senha")).toHaveAttribute("aria-invalid", "true");
  });

  it("explica quando o e-mail já existe", async () => {
    setup({ "POST /api/auth/register": () => errorResponse(409, "email_taken", "Email taken") });
    await fill({
      name: "Ana",
      email: "ana@loja.com",
      password: "segredo123",
      confirm: "segredo123",
    });
    await userEvent.click(screen.getByRole("button", { name: "Criar conta" }));
    expect(await screen.findByText(/Já existe uma conta com este e-mail/)).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "recuperar a senha" })).toBeInTheDocument();
  });

  it("tem o botão de cadastro com Google", () => {
    setup();
    expect(screen.getByRole("button", { name: "Cadastrar com Google" })).toBeInTheDocument();
  });
});
