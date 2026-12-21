import { screen, waitFor } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { NuvemshopReturn } from "@/components/integrations/nuvemshop-return";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import { makeStore, makeUser } from "@/test/fixtures";
import { callsTo, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";
import { renderWithAuth } from "@/test/render";

const STORE = makeStore();
const ROUTE = `POST /api/stores/${STORE.storeId}/integrations/nuvemshop`;
const STATE = `${STORE.storeId}.random`;

describe("NuvemshopReturn", () => {
  beforeEach(() => {
    __resetClientForTests();
    navigation.reset();
    tokenStore.set("tok");
  });

  it("conclui a conexão da loja que está no state, com a sessão do lojista", async () => {
    navigation.searchParams = new URLSearchParams({ code: "abc", state: STATE });
    const fetch = mockApi({ [ROUTE]: () => jsonResponse({ data: {} }, 201) });
    const setActiveStore = vi.fn();
    renderWithAuth(<NuvemshopReturn />, { user: makeUser(), setActiveStore });
    await waitFor(() =>
      expect(navigation.router.replace).toHaveBeenCalledWith("/configuracoes/integracoes"),
    );
    expect(setActiveStore).toHaveBeenCalledWith(STORE.storeId);
    const calls = callsTo(fetch, ROUTE);
    expect(calls).toHaveLength(1);
    expect(JSON.parse(String(calls[0]![1]!.body))).toEqual({ code: "abc", state: STATE });
    expect((calls[0]![1]!.headers as Record<string, string>).Authorization).toBe("Bearer tok");
  });

  it("explica a recusa", async () => {
    navigation.searchParams = new URLSearchParams({ code: "abc", state: STATE });
    mockApi({ [ROUTE]: () => errorResponse(409, "external_store_in_use") });
    renderWithAuth(<NuvemshopReturn />, { user: makeUser() });
    expect(await screen.findByText(/já está conectada a outra loja/)).toBeInTheDocument();
    expect(navigation.router.replace).not.toHaveBeenCalled();
  });

  it("instalação iniciada na Nuvemshop orienta a começar pelo painel", () => {
    navigation.searchParams = new URLSearchParams({ code: "abc" });
    renderWithAuth(<NuvemshopReturn />, { user: makeUser() });
    expect(screen.getByRole("link", { name: "Ir para integrações" })).toBeInTheDocument();
  });
});
