import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { AccountPage } from "@/components/settings/account-page";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import { makeUser } from "@/test/fixtures";
import { callsTo, emptyResponse, errorResponse, mockApi } from "@/test/http";
import { renderWithAuth } from "@/test/render";

describe("AccountPage", () => {
  beforeEach(() => {
    __resetClientForTests();
    tokenStore.set("tok");
  });

  it("troca a senha enviando a senha atual", async () => {
    const reloadMe = vi.fn().mockResolvedValue(null);
    const fetch = mockApi({ "POST /api/me/password": () => emptyResponse() });
    renderWithAuth(<AccountPage />, { user: makeUser(), reloadMe });
    await userEvent.type(screen.getByLabelText("Senha atual"), "antiga123");
    await userEvent.type(screen.getByLabelText("Nova senha"), "novasenha123");
    await userEvent.type(screen.getByLabelText("Confirme a nova senha"), "novasenha123");
    await userEvent.click(screen.getByRole("button", { name: "Alterar senha" }));
    await waitFor(() => expect(reloadMe).toHaveBeenCalled());
    expect(JSON.parse(String(callsTo(fetch, "POST /api/me/password")[0]![1]!.body))).toEqual({
      currentPassword: "antiga123",
      newPassword: "novasenha123",
    });
  });

  it("senha atual errada aparece no campo, sem tentar refresh", async () => {
    const fetch = mockApi({
      "POST /api/me/password": () => errorResponse(401, "invalid_credentials", "Invalid"),
    });
    renderWithAuth(<AccountPage />, { user: makeUser() });
    await userEvent.type(screen.getByLabelText("Senha atual"), "errada");
    await userEvent.type(screen.getByLabelText("Nova senha"), "novasenha123");
    await userEvent.type(screen.getByLabelText("Confirme a nova senha"), "novasenha123");
    await userEvent.click(screen.getByRole("button", { name: "Alterar senha" }));
    expect(await screen.findByText("Senha atual incorreta.")).toBeInTheDocument();
    expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(0);
  });

  it("usuário só com Google define senha sem currentPassword", async () => {
    const fetch = mockApi({ "POST /api/me/password": () => emptyResponse() });
    renderWithAuth(<AccountPage />, {
      user: makeUser({ hasPassword: false, googleLinked: true }),
    });
    expect(screen.queryByLabelText("Senha atual")).not.toBeInTheDocument();
    expect(screen.getByRole("button", { name: /Desvincular Google/ })).toBeDisabled();
    await userEvent.type(screen.getByLabelText("Nova senha"), "novasenha123");
    await userEvent.type(screen.getByLabelText("Confirme a nova senha"), "novasenha123");
    await userEvent.click(screen.getByRole("button", { name: "Definir senha" }));
    await waitFor(() => expect(callsTo(fetch, "POST /api/me/password")).toHaveLength(1));
    expect(JSON.parse(String(callsTo(fetch, "POST /api/me/password")[0]![1]!.body))).toEqual({
      newPassword: "novasenha123",
    });
  });

  it("desvincular Google trata last_login_method", async () => {
    mockApi({
      "DELETE /api/me/google": () => errorResponse(409, "last_login_method", "Last method"),
    });
    renderWithAuth(<AccountPage />, { user: makeUser({ googleLinked: true }) });
    await userEvent.click(screen.getByRole("button", { name: /Desvincular Google/ }));
    await userEvent.click(await screen.findByRole("button", { name: "Desvincular" }));
    expect(await screen.findByText(/Defina uma senha antes de desvincular/)).toBeInTheDocument();
  });

  it("vincular Google usa intent link com Bearer", async () => {
    const assign = vi.fn();
    vi.stubGlobal("location", { ...window.location, assign });
    const fetch = mockApi({
      "POST /api/auth/google/url": () =>
        new Response(JSON.stringify({ url: "https://accounts.google.com/x" }), { status: 200 }),
    });
    renderWithAuth(<AccountPage />, { user: makeUser() });
    await userEvent.click(screen.getByRole("button", { name: "Vincular conta Google" }));
    await waitFor(() => expect(assign).toHaveBeenCalledWith("https://accounts.google.com/x"));
    const init = callsTo(fetch, "POST /api/auth/google/url")[0]![1]!;
    expect(JSON.parse(String(init.body))).toEqual({
      intent: "link",
      redirectTo: "/configuracoes/conta",
    });
    expect((init.headers as Record<string, string>).Authorization).toBe("Bearer tok");
  });
});
