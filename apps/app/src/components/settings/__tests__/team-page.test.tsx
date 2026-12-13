import { screen, waitFor, within } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { TeamPage } from "@/components/settings/team-page";
import { __resetClientForTests } from "@/lib/api/client";
import { tokenStore } from "@/lib/api/token";
import type { Invitation, Member } from "@/lib/api/types";
import { MANAGER_PERMISSIONS, makeStore, makeUser } from "@/test/fixtures";
import { callsTo, emptyResponse, errorResponse, jsonResponse, mockApi } from "@/test/http";
import { navigation } from "@/test/navigation";
import { renderWithAuth } from "@/test/render";

const STORE = makeStore();
const BASE = `/api/stores/${STORE.storeId}`;
const me = makeUser();

const members: Member[] = [
  {
    userId: me.id,
    name: me.name,
    email: me.email,
    role: "owner",
    joinedAt: "2026-12-01T10:00:00Z",
  },
  {
    userId: "44444444-4444-4444-8444-444444444444",
    name: "Bruno Lima",
    email: "bruno@loja.com",
    role: "manager",
    joinedAt: "2026-12-05T10:00:00Z",
  },
  {
    userId: "55555555-5555-4555-8555-555555555555",
    name: "Carla Dias",
    email: "carla@loja.com",
    role: "owner",
    joinedAt: "2026-12-06T10:00:00Z",
  },
];

const invitations: Invitation[] = [
  {
    id: "66666666-6666-4666-8666-666666666666",
    email: "novo@loja.com",
    role: "manager",
    status: "pending",
    invitedBy: me.id,
    expiresAt: "2026-12-19T10:00:00Z",
    createdAt: "2026-12-12T10:00:00Z",
  },
];

function routes(overrides: Parameters<typeof mockApi>[0] = {}) {
  return mockApi({
    [`GET ${BASE}/members`]: () => jsonResponse({ data: members }),
    [`GET ${BASE}/invitations`]: () => jsonResponse({ data: invitations }),
    ...overrides,
  });
}

function renderTeam(store = STORE, extra: Parameters<typeof renderWithAuth>[1] = {}) {
  return renderWithAuth(<TeamPage />, { user: me, stores: [store], activeStore: store, ...extra });
}

describe("TeamPage", () => {
  beforeEach(() => {
    __resetClientForTests();
    tokenStore.set("tok");
  });

  it("lista membros com papel e convites pendentes", async () => {
    routes();
    renderTeam();
    const bruno = (await screen.findByText("Bruno Lima")).closest("tr")!;
    expect(within(bruno).getByText("Gerente")).toBeInTheDocument();
    expect(within(bruno).getAllByText("bruno@loja.com").length).toBeGreaterThan(0);
    expect(screen.getByText("(você)")).toBeInTheDocument();
    expect(await screen.findByText("novo@loja.com")).toBeInTheDocument();
  });

  it("mostra estado de carregamento e depois erro com nova tentativa", async () => {
    let fail = true;
    routes({
      [`GET ${BASE}/members`]: () =>
        fail ? errorResponse(500, "internal_error", "boom") : jsonResponse({ data: members }),
    });
    renderTeam();
    expect(screen.getAllByRole("status", { name: "Carregando" }).length).toBeGreaterThan(0);
    expect(await screen.findByText("Não foi possível carregar a equipe.")).toBeInTheDocument();
    fail = false;
    await userEvent.click(screen.getByRole("button", { name: "Tentar de novo" }));
    expect(await screen.findByText("Bruno Lima")).toBeInTheDocument();
  });

  it("mostra sem permissão quando falta member.view", () => {
    const fetch = routes();
    renderTeam(makeStore({ permissions: ["store.view"] }));
    expect(screen.getByText("Sem permissão")).toBeInTheDocument();
    expect(fetch).not.toHaveBeenCalled();
  });

  it("pede para criar loja quando não há loja ativa", () => {
    routes();
    renderWithAuth(<TeamPage />, { user: me, stores: [], activeStore: null });
    expect(screen.getByText("Você ainda não tem uma loja")).toBeInTheDocument();
  });

  it("convida um gerente e trata convite pendente", async () => {
    const fetch = routes({
      [`POST ${BASE}/invitations`]: () =>
        errorResponse(409, "invitation_pending", "Invitation pending"),
    });
    renderTeam();
    await screen.findByText("Bruno Lima");
    await userEvent.click(screen.getByRole("button", { name: "Convidar" }));
    const dialog = await screen.findByRole("dialog");
    await userEvent.type(within(dialog).getByLabelText("E-mail"), "novo@loja.com");
    await userEvent.click(within(dialog).getByRole("button", { name: "Enviar convite" }));
    expect(await within(dialog).findByText(/Já existe um convite pendente/)).toBeInTheDocument();
    expect(JSON.parse(String(callsTo(fetch, `POST ${BASE}/invitations`)[0]![1]!.body))).toEqual({
      email: "novo@loja.com",
      role: "manager",
    });
  });

  it("explica quando a pessoa já é membro", async () => {
    routes({
      [`POST ${BASE}/invitations`]: () => errorResponse(409, "already_member", "Already member"),
    });
    renderTeam();
    await screen.findByText("Bruno Lima");
    await userEvent.click(screen.getByRole("button", { name: "Convidar" }));
    const dialog = await screen.findByRole("dialog");
    await userEvent.type(within(dialog).getByLabelText("E-mail"), "bruno@loja.com");
    await userEvent.click(within(dialog).getByRole("button", { name: "Enviar convite" }));
    expect(
      await within(dialog).findByText("Esta pessoa já faz parte da equipe."),
    ).toBeInTheDocument();
  });

  it("valida o e-mail do convite no cliente", async () => {
    const fetch = routes();
    renderTeam();
    await screen.findByText("Bruno Lima");
    await userEvent.click(screen.getByRole("button", { name: "Convidar" }));
    const dialog = await screen.findByRole("dialog");
    await userEvent.type(within(dialog).getByLabelText("E-mail"), "nao-e-email");
    await userEvent.click(within(dialog).getByRole("button", { name: "Enviar convite" }));
    expect(await within(dialog).findByText("Informe um e-mail válido.")).toBeInTheDocument();
    expect(callsTo(fetch, `POST ${BASE}/invitations`)).toHaveLength(0);
  });

  it("gerente não vê a opção de convidar proprietário nem ações de papel", async () => {
    routes();
    const manager = makeStore({ role: "manager", permissions: MANAGER_PERMISSIONS });
    renderTeam(manager);
    await screen.findByText("Bruno Lima");
    // Pode remover o outro gerente, mas não proprietários e não muda papéis.
    expect(screen.getByRole("button", { name: "Ações para Bruno Lima" })).toBeInTheDocument();
    expect(screen.queryByRole("button", { name: "Ações para Carla Dias" })).not.toBeInTheDocument();
    await userEvent.click(screen.getByRole("button", { name: "Ações para Bruno Lima" }));
    expect(screen.queryByRole("menuitem", { name: "Alterar papel" })).not.toBeInTheDocument();
    await userEvent.keyboard("{Escape}");
    await userEvent.click(screen.getByRole("button", { name: "Convidar" }));
    expect(
      await screen.findByText(/Só proprietários podem convidar outros proprietários/),
    ).toBeInTheDocument();
  });

  it("altera o papel e mostra last_owner quando a API recusa", async () => {
    routes({
      [`PATCH ${BASE}/members/${members[2]!.userId}`]: () =>
        errorResponse(409, "last_owner", "Last owner"),
    });
    renderTeam();
    await screen.findByText("Carla Dias");
    await userEvent.click(screen.getByRole("button", { name: "Ações para Carla Dias" }));
    await userEvent.click(await screen.findByRole("menuitem", { name: "Alterar papel" }));
    const dialog = await screen.findByRole("dialog");
    await userEvent.click(within(dialog).getByRole("button", { name: "Salvar" }));
    expect(await screen.findByText(/pelo menos um proprietário/)).toBeInTheDocument();
  });

  it("remove membro após confirmação e recarrega a lista", async () => {
    const fetch = routes({
      [`DELETE ${BASE}/members/${members[1]!.userId}`]: () => emptyResponse(),
    });
    renderTeam();
    await screen.findByText("Bruno Lima");
    await userEvent.click(screen.getByRole("button", { name: "Ações para Bruno Lima" }));
    await userEvent.click(await screen.findByRole("menuitem", { name: "Remover da loja" }));
    const dialog = await screen.findByRole("dialog");
    await userEvent.click(within(dialog).getByRole("button", { name: "Remover" }));
    expect(await screen.findByText("Bruno Lima foi removido da loja.")).toBeInTheDocument();
    await waitFor(() => expect(callsTo(fetch, `GET ${BASE}/members`)).toHaveLength(2));
  });

  it("reenvia e revoga convites", async () => {
    const id = invitations[0]!.id;
    const fetch = routes({
      [`POST ${BASE}/invitations/${id}/resend`]: () => jsonResponse({ data: invitations[0] }),
      [`DELETE ${BASE}/invitations/${id}`]: () => emptyResponse(),
    });
    renderTeam();
    await userEvent.click(
      await screen.findByRole("button", { name: "Reenviar convite para novo@loja.com" }),
    );
    expect(await screen.findByText("Convite reenviado para novo@loja.com.")).toBeInTheDocument();
    await userEvent.click(
      screen.getByRole("button", { name: "Revogar convite para novo@loja.com" }),
    );
    const dialog = await screen.findByRole("dialog");
    await userEvent.click(within(dialog).getByRole("button", { name: "Revogar" }));
    await waitFor(() => expect(callsTo(fetch, `DELETE ${BASE}/invitations/${id}`)).toHaveLength(1));
  });

  it("sai da loja e trata o último proprietário", async () => {
    const reloadMe = vi.fn().mockResolvedValue(null);
    let lastOwner = true;
    routes({
      [`POST ${BASE}/leave`]: () =>
        lastOwner ? errorResponse(409, "last_owner", "Last owner") : emptyResponse(),
    });
    renderTeam(STORE, { reloadMe });
    await screen.findByText("Bruno Lima");
    await userEvent.click(screen.getByRole("button", { name: "Sair da loja" }));
    let dialog = await screen.findByRole("dialog");
    await userEvent.click(within(dialog).getByRole("button", { name: "Sair da loja" }));
    expect(await screen.findByText(/Você é o único proprietário/)).toBeInTheDocument();

    lastOwner = false;
    dialog = screen.getByRole("dialog");
    await userEvent.click(within(dialog).getByRole("button", { name: "Sair da loja" }));
    await waitFor(() => expect(navigation.router.replace).toHaveBeenCalledWith("/painel"));
    expect(reloadMe).toHaveBeenCalled();
  });
});
