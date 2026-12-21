import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { IntegrationsPage, POLLING_INTERVAL } from "@/components/integrations/integrations-page";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import type { StoreConnection } from "@/lib/api/types";
import { makeStore, makeUser } from "@/test/fixtures";
import { callsTo, emptyResponse, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { renderWithAuth } from "@/test/render";

const STORE = makeStore();
const PATH = `/api/stores/${STORE.storeId}/integrations/nuvemshop`;

function makeConnection(overrides: Partial<StoreConnection> = {}): StoreConnection {
  return {
    status: "synchronized",
    failureReason: null,
    disconnectReason: null,
    externalStore: { id: "789", name: "Loja da Ana", url: "https://loja.example.com" },
    progress: null,
    counts: { customers: 1234, products: 20, orders: 300 },
    connectedAt: "2026-12-21T12:00:00Z",
    lastSynchronizedAt: "2026-12-21T12:00:00Z",
    ...overrides,
  };
}

function mockConnection(connection: StoreConnection, routes: Parameters<typeof mockApi>[0] = {}) {
  return mockApi({
    [`GET ${PATH}`]: () => jsonResponse({ data: connection }),
    [`GET ${PATH}/data-requests`]: () => jsonResponse({ data: [] }),
    ...routes,
  });
}

function renderPage(store = STORE) {
  return renderWithAuth(<IntegrationsPage />, {
    user: makeUser(),
    stores: [store],
    activeStore: store,
  });
}

describe("IntegrationsPage", () => {
  beforeEach(() => {
    __resetClientForTests();
    tokenStore.set("tok");
  });

  it("leva à autorização da Nuvemshop", async () => {
    const assign = vi.fn();
    vi.stubGlobal("location", { ...window.location, assign });
    mockConnection(makeConnection({ status: "not_connected", externalStore: null }), {
      [`POST ${PATH}/authorization`]: () =>
        jsonResponse({ url: "https://www.nuvemshop.com.br/apps/1/authorize" }),
    });
    renderPage();
    await userEvent.click(await screen.findByRole("button", { name: "Conectar Nuvemshop" }));
    await waitFor(() =>
      expect(assign).toHaveBeenCalledWith("https://www.nuvemshop.com.br/apps/1/authorize"),
    );
  });

  it("mostra a loja sincronizada com os totais", async () => {
    mockConnection(makeConnection());
    renderPage();
    expect(await screen.findByText("Sincronizada")).toBeInTheDocument();
    expect(screen.getByText("1.234")).toBeInTheDocument();
    expect(screen.queryByRole("progressbar")).not.toBeInTheDocument();
  });

  it("acompanha a importação até terminar", async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    let calls = 0;
    const fetch = mockApi({
      [`GET ${PATH}`]: () =>
        jsonResponse({
          data:
            calls++ === 0
              ? makeConnection({ status: "importing", progress: 40 })
              : makeConnection(),
        }),
      [`GET ${PATH}/data-requests`]: () => jsonResponse({ data: [] }),
    });
    renderPage();
    expect(await screen.findByRole("progressbar")).toHaveAttribute("aria-valuenow", "40");
    await vi.advanceTimersByTimeAsync(POLLING_INTERVAL);
    expect(await screen.findByText("Sincronizada")).toBeInTheDocument();
    await vi.advanceTimersByTimeAsync(3 * POLLING_INTERVAL);
    expect(callsTo(fetch, `GET ${PATH}`)).toHaveLength(2);
    vi.useRealTimers();
  });

  it("acesso recusado pede nova autorização", async () => {
    mockConnection(makeConnection({ status: "failed", failureReason: "access_revoked" }));
    renderPage();
    expect(await screen.findByText("A Nuvemshop recusou nosso acesso.")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Conectar de novo" })).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Tentar de novo" })).not.toBeInTheDocument();
  });

  it("falha temporária permite tentar de novo", async () => {
    const fetch = mockConnection(
      makeConnection({ status: "failed", failureReason: "provider_unavailable" }),
      { [`POST ${PATH}/synchronization`]: () => emptyResponse(202) },
    );
    renderPage();
    await userEvent.click(await screen.findByRole("button", { name: "Tentar de novo" }));
    await waitFor(() => expect(callsTo(fetch, `POST ${PATH}/synchronization`)).toHaveLength(1));
  });

  it("desconecta só depois de confirmar", async () => {
    const fetch = mockConnection(makeConnection(), { [`DELETE ${PATH}`]: () => emptyResponse() });
    renderPage();
    await userEvent.click(await screen.findByRole("button", { name: "Desconectar" }));
    expect(callsTo(fetch, `DELETE ${PATH}`)).toHaveLength(0);
    const dialog = await screen.findByRole("dialog");
    expect(dialog).toHaveTextContent("Os dados já importados continuam aqui.");
    await userEvent.click(
      Array.from(dialog.querySelectorAll("button")).find(
        (button) => button.textContent === "Desconectar",
      )!,
    );
    await waitFor(() => expect(callsTo(fetch, `DELETE ${PATH}`)).toHaveLength(1));
  });

  it("sem permissão vê o estado, mas não altera", async () => {
    const fetch = mockConnection(makeConnection());
    renderPage(makeStore({ permissions: ["store.view"] }));
    expect(await screen.findByText("Sincronizada")).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Desconectar" })).not.toBeInTheDocument();
    expect(callsTo(fetch, `GET ${PATH}/data-requests`)).toHaveLength(0);
  });

  it("lista os pedidos de dados de clientes", async () => {
    mockConnection(makeConnection(), {
      [`GET ${PATH}/data-requests`]: () =>
        jsonResponse({
          data: [{ id: "r1", customerId: "101", requestedAt: "2026-12-21T12:00:00Z" }],
        }),
    });
    renderPage();
    expect(await screen.findByText("Cliente 101")).toBeInTheDocument();
    expect(screen.getByRole("button", { name: "Baixar dados" })).toBeInTheDocument();
  });

  it("mostra o erro de carregamento", async () => {
    mockConnection(makeConnection(), {
      [`GET ${PATH}`]: () => errorResponse(500, "internal_error"),
    });
    renderPage();
    expect(await screen.findByText("Não foi possível carregar a conexão.")).toBeInTheDocument();
  });
});
