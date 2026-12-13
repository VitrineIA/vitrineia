import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import { AuthProvider, useAuth } from "@/lib/auth/auth-provider";
import { RequireAuth } from "@/lib/auth/require-auth";
import { makeMe, makeStore, MANAGER_PERMISSIONS } from "@/test/fixtures";
import { callsTo, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";

const token = { accessToken: "tok", tokenType: "Bearer", expiresIn: 900 };

function Probe() {
  const { status, user, activeStore, can, setActiveStore, stores } = useAuth();
  return (
    <div>
      <p>status:{status}</p>
      <p>user:{user?.email ?? "-"}</p>
      <p>store:{activeStore?.storeName ?? "-"}</p>
      <p>can-audit:{String(can("audit.view"))}</p>
      {stores.map((store) => (
        <button key={store.storeId} onClick={() => setActiveStore(store.storeId)}>
          usar {store.storeName}
        </button>
      ))}
    </div>
  );
}

describe("AuthProvider", () => {
  beforeEach(() => {
    __resetClientForTests();
    navigation.reset();
  });

  it("faz refresh silencioso ao carregar e busca /api/me", async () => {
    const fetch = mockApi({
      "POST /api/auth/refresh": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe()),
    });
    render(
      <AuthProvider>
        <Probe />
      </AuthProvider>,
    );
    expect(screen.getByText("status:loading")).toBeInTheDocument();
    expect(await screen.findByText("status:authenticated")).toBeInTheDocument();
    expect(screen.getByText("user:ana@loja.com")).toBeInTheDocument();
    expect(screen.getByText("can-audit:true")).toBeInTheDocument();
    expect(callsTo(fetch, "POST /api/auth/refresh")).toHaveLength(1);
    expect(tokenStore.get()).toBe("tok");
  });

  it("fica deslogado quando não há cookie de refresh", async () => {
    mockApi({ "POST /api/auth/refresh": () => errorResponse(401, "unauthenticated") });
    render(
      <AuthProvider>
        <Probe />
      </AuthProvider>,
    );
    expect(await screen.findByText("status:unauthenticated")).toBeInTheDocument();
  });

  it("troca a loja ativa, persiste a escolha e recalcula as permissões", async () => {
    const manager = makeStore({
      storeId: "33333333-3333-4333-8333-333333333333",
      storeName: "Loja B",
      role: "manager",
      permissions: MANAGER_PERMISSIONS,
    });
    mockApi({
      "POST /api/auth/refresh": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe({ stores: [makeStore(), manager] })),
    });
    render(
      <AuthProvider>
        <Probe />
      </AuthProvider>,
    );
    expect(await screen.findByText("store:Loja da Ana")).toBeInTheDocument();
    await userEvent.click(screen.getByRole("button", { name: "usar Loja B" }));
    expect(screen.getByText("store:Loja B")).toBeInTheDocument();
    expect(screen.getByText("can-audit:false")).toBeInTheDocument();
    expect(window.localStorage.getItem("vitrineia.activeStoreId")).toBe(manager.storeId);
  });

  it("restaura a loja ativa salva", async () => {
    const secondStore = makeStore({
      storeId: "33333333-3333-4333-8333-333333333333",
      storeName: "Loja B",
    });
    window.localStorage.setItem("vitrineia.activeStoreId", secondStore.storeId);
    mockApi({
      "POST /api/auth/refresh": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe({ stores: [makeStore(), secondStore] })),
    });
    render(
      <AuthProvider>
        <Probe />
      </AuthProvider>,
    );
    expect(await screen.findByText("store:Loja B")).toBeInTheDocument();
  });

  it("nunca grava o access token no storage do navegador", async () => {
    mockApi({
      "POST /api/auth/refresh": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe()),
    });
    render(
      <AuthProvider>
        <Probe />
      </AuthProvider>,
    );
    await screen.findByText("status:authenticated");
    const stored = Object.keys(window.localStorage).map((key) => window.localStorage.getItem(key));
    expect(stored.join("|")).not.toContain("tok");
    expect(window.sessionStorage.length).toBe(0);
  });
});

describe("RequireAuth", () => {
  beforeEach(() => {
    __resetClientForTests();
    navigation.reset();
  });

  it("redireciona para /login com redirectTo quando não há sessão", async () => {
    navigation.pathname = "/configuracoes/equipe";
    mockApi({ "POST /api/auth/refresh": () => errorResponse(401, "unauthenticated") });
    render(
      <AuthProvider>
        <RequireAuth>
          <p>área logada</p>
        </RequireAuth>
      </AuthProvider>,
    );
    await vi.waitFor(() =>
      expect(navigation.router.replace).toHaveBeenCalledWith(
        "/login?redirectTo=%2Fconfiguracoes%2Fequipe",
      ),
    );
    expect(screen.queryByText("área logada")).not.toBeInTheDocument();
  });

  it("renderiza o conteúdo quando autenticado", async () => {
    mockApi({
      "POST /api/auth/refresh": () => jsonResponse(token),
      "GET /api/me": () => jsonResponse(makeMe()),
    });
    render(
      <AuthProvider>
        <RequireAuth>
          <p>área logada</p>
        </RequireAuth>
      </AuthProvider>,
    );
    expect(await screen.findByText("área logada")).toBeInTheDocument();
  });
});
