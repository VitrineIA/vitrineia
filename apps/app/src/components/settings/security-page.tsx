"use client";

import { ChevronLeft, ChevronRight, ShieldCheck } from "lucide-react";
import * as React from "react";
import { EmptyState } from "@/components/empty-state";
import { NoPermission } from "@/components/no-permission";
import { NoStore } from "@/components/no-store";
import { PageHeader } from "@/components/page-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { listAuditEvents } from "@/lib/api/audit";
import { listMembers } from "@/lib/api/team";
import type { AuditEvent, PageMeta } from "@/lib/api/types";
import { useAuth } from "@/lib/auth/auth-provider";
import { auditActionLabel } from "@/lib/labels";
import { errorMessage } from "@/lib/messages";
import { formatDateTime } from "@/lib/utils";

const PER_PAGE = 20;

type State =
  | { kind: "loading" }
  | { kind: "ready"; events: AuditEvent[]; meta: PageMeta }
  | { kind: "error"; message: string };

function formatMetadata(metadata: Record<string, unknown>): string {
  return Object.entries(metadata ?? {})
    .slice(0, 4)
    .map(
      ([key, value]) =>
        `${key}: ${typeof value === "object" ? JSON.stringify(value) : String(value)}`,
    )
    .join(" · ");
}

export function SecurityPage() {
  const { activeStore } = useAuth();
  return <SecurityPageContent key={activeStore?.storeId ?? "none"} />;
}

function SecurityPageContent() {
  const { activeStore, can } = useAuth();
  const storeId = activeStore?.storeId ?? null;
  const allowed = can("audit.view");
  const canViewMembers = can("member.view");
  const [page, setPage] = React.useState(1);
  const [state, setState] = React.useState<State>({ kind: "loading" });
  const [names, setNames] = React.useState<Record<string, string>>({});

  React.useEffect(() => {
    if (!storeId || !allowed) return;
    const controller = new AbortController();
    listAuditEvents(storeId, { page, perPage: PER_PAGE }, controller.signal)
      .then((response) => setState({ kind: "ready", events: response.data, meta: response.meta }))
      .catch((error: unknown) => {
        if (error instanceof DOMException && error.name === "AbortError") return;
        setState({ kind: "error", message: errorMessage(error) });
      });
    return () => controller.abort();
  }, [storeId, allowed, page]);

  // Nomes dos atores (melhor esforço; a auditoria funciona sem isso).
  React.useEffect(() => {
    if (!storeId || !allowed || !canViewMembers) return;
    const controller = new AbortController();
    listMembers(storeId, controller.signal)
      .then((members) =>
        setNames(Object.fromEntries(members.map((member) => [member.userId, member.name]))),
      )
      .catch(() => {});
    return () => controller.abort();
  }, [storeId, allowed, canViewMembers]);

  const header = (
    <PageHeader
      title="Segurança e auditoria"
      description="Logins, mudanças de senha, convites e alterações de equipe da loja."
    />
  );

  if (!activeStore) {
    return (
      <>
        {header}
        <NoStore />
      </>
    );
  }
  if (!allowed) {
    return (
      <>
        {header}
        <NoPermission description="Só proprietários da loja veem os eventos de segurança." />
      </>
    );
  }

  const totalPages =
    state.kind === "ready" ? Math.max(1, Math.ceil(state.meta.total / state.meta.perPage)) : 1;

  return (
    <>
      {header}
      <Card>
        <CardContent className="pt-6">
          {state.kind === "loading" ? (
            <div className="flex flex-col gap-3" role="status" aria-label="Carregando eventos">
              {Array.from({ length: 5 }, (_, index) => (
                <Skeleton key={index} className="h-10 w-full" />
              ))}
            </div>
          ) : state.kind === "error" ? (
            <Alert variant="danger" title="Não foi possível carregar os eventos.">
              {state.message}
            </Alert>
          ) : state.events.length === 0 ? (
            <EmptyState
              icon={ShieldCheck}
              title="Nenhum evento registrado"
              description="Os eventos de segurança da loja aparecem aqui."
            />
          ) : (
            <>
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Quando</TableHead>
                    <TableHead>Evento</TableHead>
                    <TableHead className="hidden md:table-cell">Quem</TableHead>
                    <TableHead className="hidden lg:table-cell">Detalhes</TableHead>
                    <TableHead className="hidden sm:table-cell">IP</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {state.events.map((event) => (
                    <TableRow key={event.id}>
                      <TableCell className="whitespace-nowrap text-muted">
                        {formatDateTime(event.occurredAt)}
                      </TableCell>
                      <TableCell>
                        <span className="font-medium">{auditActionLabel(event.action)}</span>
                        <span className="block font-mono text-xs text-muted">{event.action}</span>
                      </TableCell>
                      <TableCell className="hidden md:table-cell">
                        {event.actorId ? (
                          (names[event.actorId] ?? (
                            <span className="font-mono text-xs text-muted">
                              {event.actorId.slice(0, 8)}
                            </span>
                          ))
                        ) : (
                          <span className="text-muted">Sistema</span>
                        )}
                      </TableCell>
                      <TableCell className="hidden max-w-xs truncate text-xs text-muted lg:table-cell">
                        {formatMetadata(event.metadata) || "—"}
                      </TableCell>
                      <TableCell className="hidden font-mono text-xs text-muted sm:table-cell">
                        {event.ip ?? "—"}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
              <nav
                aria-label="Paginação"
                className="mt-4 flex items-center justify-between gap-3 text-sm text-muted"
              >
                <span>
                  Página {state.meta.page} de {totalPages} · {state.meta.total} eventos
                </span>
                <div className="flex gap-2">
                  <Button
                    variant="outline"
                    size="sm"
                    disabled={page <= 1}
                    onClick={() => setPage((currentPage) => currentPage - 1)}
                  >
                    <ChevronLeft aria-hidden /> Anterior
                  </Button>
                  <Button
                    variant="outline"
                    size="sm"
                    disabled={page >= totalPages}
                    onClick={() => setPage((currentPage) => currentPage + 1)}
                  >
                    Próxima <ChevronRight aria-hidden />
                  </Button>
                </div>
              </nav>
            </>
          )}
        </CardContent>
      </Card>
    </>
  );
}
