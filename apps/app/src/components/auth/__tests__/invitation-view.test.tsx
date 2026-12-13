import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { InvitationView } from "@/components/auth/invitation-view";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import type { InvitationPreview } from "@/lib/api/types";
import { makeStore, makeUser } from "@/test/fixtures";
import { callsTo, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";
import { renderWithAuth } from "@/test/render";

const TOKEN = "tok-convite";
const preview: InvitationPreview = {
  storeName: "Loja Demo",
  email: "ana@loja.com",
  role: "manager",
  status: "pending",
  expiresAt: "2026-12-19T10:00:00Z",
  accountExists: true,
};

function previewRoute(data: Partial<InvitationPreview> = {}) {
  return {
    [`GET /api/invitations/${TOKEN}`]: () => jsonResponse({ data: { ...preview, ...data } }),
  };
}

describe("InvitationView", () => {
  beforeEach(() => {
    __resetClientForTests();
  });

  it("deslogado com conta existente: oferece entrar, cadastro e Google", async () => {
    mockApi(previewRoute());
    renderWithAuth(<InvitationView token={TOKEN} />, { status: "unauthenticated" });
    expect(await screen.findByText("Convite para Loja Demo")).toBeInTheDocument();
    expect(screen.getByText("Gerente")).toBeInTheDocument();
    expect(screen.getByRole("link", { name: "Entrar para aceitar" })).toHaveAttribute(
      "href",
      "/login?redirectTo=%2Fconvite%2Ftok-convite&email=ana%40loja.com",
    );
    expect(screen.getByRole("link", { name: "Criar conta" })).toHaveAttribute(
      "href",
      "/cadastro?invitationToken=tok-convite&email=ana%40loja.com",
    );
    expect(screen.getByRole("button", { name: "Continuar com Google" })).toBeInTheDocument();
  });

  it("deslogado sem conta: leva ao cadastro com o token do convite", async () => {
    mockApi(previewRoute({ accountExists: false }));
    renderWithAuth(<InvitationView token={TOKEN} />, { status: "unauthenticated" });
    expect(await screen.findByRole("link", { name: "Criar conta e aceitar" })).toHaveAttribute(
      "href",
      "/cadastro?invitationToken=tok-convite&email=ana%40loja.com",
    );
  });

  it("Google no convite envia invitationToken e redirectTo", async () => {
    const assign = vi.fn();
    vi.stubGlobal("location", { ...window.location, assign });
    const fetch = mockApi({
      ...previewRoute(),
      "POST /api/auth/google/url": () => jsonResponse({ url: "https://accounts.google.com/x" }),
    });
    renderWithAuth(<InvitationView token={TOKEN} />, { status: "unauthenticated" });
    await userEvent.click(await screen.findByRole("button", { name: "Continuar com Google" }));
    await waitFor(() => expect(assign).toHaveBeenCalled());
    expect(JSON.parse(String(callsTo(fetch, "POST /api/auth/google/url")[0]![1]!.body))).toEqual({
      intent: "login",
      invitationToken: TOKEN,
      redirectTo: `/convite/${TOKEN}`,
    });
  });

  it("logado com o mesmo e-mail: aceita, recarrega /me e ativa a loja", async () => {
    tokenStore.set("tok");
    const reloadMe = vi.fn().mockResolvedValue(null);
    const setActiveStore = vi.fn();
    const store = makeStore({ storeName: "Loja Demo", role: "manager" });
    const fetch = mockApi({
      ...previewRoute(),
      [`POST /api/invitations/${TOKEN}/accept`]: () => jsonResponse({ data: store }),
    });
    renderWithAuth(<InvitationView token={TOKEN} />, {
      user: makeUser({ email: "ANA@loja.com" }),
      reloadMe,
      setActiveStore,
    });
    await userEvent.click(await screen.findByRole("button", { name: "Aceitar convite" }));
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/painel"));
    expect(callsTo(fetch, `POST /api/invitations/${TOKEN}/accept`)).toHaveLength(1);
    expect(reloadMe).toHaveBeenCalled();
    expect(setActiveStore).toHaveBeenCalledWith(store.storeId);
  });

  it("logado com outro e-mail: avisa e não oferece aceitar", async () => {
    mockApi(previewRoute());
    renderWithAuth(<InvitationView token={TOKEN} />, {
      user: makeUser({ email: "outra@pessoa.com" }),
    });
    expect(await screen.findByText("Este convite é para outro e-mail")).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Aceitar convite" })).not.toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Entrar com outra conta" })).toBeInTheDocument();
  });

  it("mostra erro quando o aceite volta expirado (410)", async () => {
    tokenStore.set("tok");
    mockApi({
      ...previewRoute(),
      [`POST /api/invitations/${TOKEN}/accept`]: () =>
        errorResponse(410, "invitation_expired", "Expired"),
    });
    renderWithAuth(<InvitationView token={TOKEN} />, { user: makeUser() });
    await userEvent.click(await screen.findByRole("button", { name: "Aceitar convite" }));
    expect(await screen.findByText(/Este convite expirou/)).toBeInTheDocument();
  });

  it.each([
    ["expired", "Este convite expirou"],
    ["revoked", "Este convite foi cancelado"],
    ["accepted", "Este convite já foi aceito"],
  ] as const)("convite %s mostra a mensagem certa", async (status, text) => {
    mockApi(previewRoute({ status }));
    renderWithAuth(<InvitationView token={TOKEN} />, { status: "unauthenticated" });
    expect(await screen.findByText(text)).toBeInTheDocument();
  });

  it("convite inexistente (404)", async () => {
    mockApi({
      [`GET /api/invitations/${TOKEN}`]: () => errorResponse(404, "not_found", "Not found"),
    });
    renderWithAuth(<InvitationView token={TOKEN} />, { status: "unauthenticated" });
    expect(await screen.findByText("Convite não encontrado")).toBeInTheDocument();
  });
});
