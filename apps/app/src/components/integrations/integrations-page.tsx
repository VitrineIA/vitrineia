"use client";

import { Download, Plug, RefreshCw, Unplug } from "lucide-react";
import * as React from "react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { NoStore } from "@/components/no-store";
import { PageHeader } from "@/components/page-header";
import { Alert } from "@/components/ui/alert";
import { Badge, type BadgeProperties } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { toast } from "@/components/ui/sonner";
import {
  disconnectStore,
  exportCustomerData,
  getConnection,
  listDataRequests,
  startAuthorization,
  synchronizeStore,
} from "@/lib/api/nuvemshop";
import type {
  ConnectionFailureReason,
  ConnectionStatus,
  CustomerDataRequest,
  StoreConnection,
} from "@/lib/api/types";
import { useAuth } from "@/lib/auth/auth-provider";
import { errorMessage } from "@/lib/messages";
import { formatDateTime } from "@/lib/utils";

export const POLLING_INTERVAL = 4000;

const STATUS: Record<ConnectionStatus, { label: string; variant: BadgeProperties["variant"] }> = {
  not_connected: { label: "Não conectada", variant: "muted" },
  connected: { label: "Conectada", variant: "accent" },
  importing: { label: "Importando", variant: "accent" },
  synchronized: { label: "Sincronizada", variant: "success" },
  failed: { label: "Com erro", variant: "danger" },
  disconnected: { label: "Desconectada", variant: "muted" },
};

const FAILURES: Record<ConnectionFailureReason, { title: string; description: string }> = {
  access_revoked: {
    title: "A Nuvemshop recusou nosso acesso.",
    description: "O aplicativo pode ter sido removido ou perdido permissões. Conecte de novo.",
  },
  payment_required: {
    title: "A Nuvemshop suspendeu o acesso à sua loja.",
    description:
      "Isso acontece quando há um pagamento pendente na Nuvemshop. Depois de regularizar, tente de novo.",
  },
  provider_unavailable: {
    title: "A Nuvemshop não respondeu.",
    description: "O que já foi importado está salvo. Ao tentar de novo, continuamos de onde parou.",
  },
};

const numberFormatter = new Intl.NumberFormat("pt-BR");

function isAbort(error: unknown): boolean {
  return error instanceof DOMException && error.name === "AbortError";
}

export function IntegrationsPage() {
  const { activeStore } = useAuth();
  return (
    <>
      <PageHeader
        title="Integrações"
        description="De onde vêm os clientes, pedidos e produtos da sua loja."
      />
      {activeStore ? (
        <NuvemshopConnection key={activeStore.storeId} storeId={activeStore.storeId} />
      ) : (
        <NoStore />
      )}
    </>
  );
}

function NuvemshopConnection({ storeId }: { storeId: string }) {
  const { can } = useAuth();
  const canManage = can("integration.manage");
  const [connection, setConnection] = React.useState<StoreConnection | null>(null);
  const [failure, setFailure] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState<"connect" | "synchronize" | null>(null);
  const [confirming, setConfirming] = React.useState(false);
  const [version, setVersion] = React.useState(0);
  const reload = () => setVersion((current) => current + 1);

  React.useEffect(() => {
    const controller = new AbortController();
    let timer: ReturnType<typeof setTimeout> | undefined;
    async function load() {
      let working = false;
      try {
        const next = await getConnection(storeId, controller.signal);
        setConnection(next);
        setFailure(null);
        working = next.status === "connected" || next.status === "importing";
      } catch (error) {
        if (isAbort(error)) return;
        setFailure(errorMessage(error));
      }
      if (working && !controller.signal.aborted) {
        timer = setTimeout(() => void load(), POLLING_INTERVAL);
      }
    }
    void load();
    return () => {
      controller.abort();
      clearTimeout(timer);
    };
  }, [storeId, version]);

  async function handleConnect() {
    setPending("connect");
    try {
      window.location.assign(await startAuthorization(storeId));
    } catch (error) {
      toast.error(errorMessage(error));
      setPending(null);
    }
  }

  async function handleSynchronize() {
    setPending("synchronize");
    try {
      await synchronizeStore(storeId);
      toast.success("Sincronização iniciada.");
      reload();
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setPending(null);
    }
  }

  async function handleDisconnect() {
    try {
      await disconnectStore(storeId);
      setConfirming(false);
      toast.success("Nuvemshop desconectada.");
      reload();
    } catch (error) {
      toast.error(errorMessage(error));
    }
  }

  if (!connection) {
    return failure ? (
      <Alert variant="danger" title="Não foi possível carregar a conexão.">
        {failure}
      </Alert>
    ) : (
      <div role="status" aria-label="Carregando conexão">
        <Skeleton className="h-56 w-full" />
      </div>
    );
  }

  const { status, failureReason, externalStore } = connection;
  const active = !["not_connected", "disconnected"].includes(status);
  const mustAuthorize = !active || failureReason === "access_revoked";
  const importing = status === "connected" || status === "importing";

  return (
    <div className="flex flex-col gap-6">
      <Card>
        <CardHeader>
          <div className="flex flex-wrap items-center justify-between gap-3">
            <CardTitle>Nuvemshop</CardTitle>
            <Badge variant={STATUS[status].variant}>{STATUS[status].label}</Badge>
          </div>
          <CardDescription>
            {externalStore ? (
              externalStore.url ? (
                <a
                  className="underline underline-offset-4"
                  href={externalStore.url}
                  target="_blank"
                  rel="noreferrer"
                >
                  {externalStore.name}
                </a>
              ) : (
                externalStore.name
              )
            ) : (
              "Conecte sua loja para importar clientes, pedidos e produtos. A VitrineIA só lê: não altera nada na sua loja."
            )}
          </CardDescription>
        </CardHeader>
        <CardContent className="flex flex-col gap-5 empty:hidden">
          {failure ? (
            <Alert variant="warning" title="Não foi possível atualizar esta tela.">
              {failure}
            </Alert>
          ) : null}
          {status === "failed" && failureReason ? (
            <Alert variant="danger" title={FAILURES[failureReason].title}>
              {FAILURES[failureReason].description}
            </Alert>
          ) : null}
          {status === "disconnected" ? (
            <Alert
              title={
                connection.disconnectReason === "uninstalled"
                  ? "O aplicativo foi removido na Nuvemshop."
                  : "A loja foi desconectada."
              }
            >
              Os dados já importados continuam aqui, mas não são mais atualizados.
            </Alert>
          ) : null}
          {importing ? <ImportProgress progress={connection.progress ?? 0} /> : null}
          {externalStore ? (
            <dl className="grid grid-cols-3 gap-4">
              <Count label="Clientes" value={connection.counts.customers} />
              <Count label="Pedidos" value={connection.counts.orders} />
              <Count label="Produtos" value={connection.counts.products} />
            </dl>
          ) : null}
          {connection.lastSynchronizedAt ? (
            <p className="text-sm text-muted">
              Última sincronização: {formatDateTime(connection.lastSynchronizedAt)}
            </p>
          ) : null}
        </CardContent>
        <CardFooter className="flex-wrap pt-3">
          {!canManage ? (
            <p className="text-sm text-muted">
              Seu papel nesta loja não permite alterar a conexão.
            </p>
          ) : (
            <>
              {mustAuthorize ? (
                <Button loading={pending === "connect"} onClick={() => void handleConnect()}>
                  <Plug aria-hidden />{" "}
                  {status === "not_connected" ? "Conectar Nuvemshop" : "Conectar de novo"}
                </Button>
              ) : null}
              {!mustAuthorize && !importing ? (
                <Button
                  variant="secondary"
                  loading={pending === "synchronize"}
                  onClick={() => void handleSynchronize()}
                >
                  <RefreshCw aria-hidden />{" "}
                  {status === "failed" ? "Tentar de novo" : "Sincronizar agora"}
                </Button>
              ) : null}
              {active ? (
                <Button variant="ghost" onClick={() => setConfirming(true)}>
                  <Unplug aria-hidden /> Desconectar
                </Button>
              ) : null}
            </>
          )}
        </CardFooter>
      </Card>
      {canManage && externalStore ? <DataRequests storeId={storeId} /> : null}
      <ConfirmDialog
        open={confirming}
        onOpenChange={setConfirming}
        title="Desconectar a Nuvemshop?"
        description="Clientes, pedidos e produtos param de ser atualizados. Os dados já importados continuam aqui. Para retirar também a permissão do aplicativo, remova a VitrineIA no painel da Nuvemshop."
        confirmLabel="Desconectar"
        onConfirm={handleDisconnect}
      />
    </div>
  );
}

function ImportProgress({ progress }: { progress: number }) {
  return (
    <div className="flex flex-col gap-2">
      <div
        role="progressbar"
        aria-label="Importação dos dados"
        aria-valuemin={0}
        aria-valuemax={100}
        aria-valuenow={progress}
        className="h-2 overflow-hidden rounded-full bg-surface-raised"
      >
        <div
          className="h-full rounded-full bg-primary transition-[width]"
          style={{ width: `${Math.max(progress, 2)}%` }}
        />
      </div>
      <p className="text-sm text-muted">
        Importando seus dados. Lojas grandes podem levar algumas horas; você pode sair desta tela.
      </p>
    </div>
  );
}

function Count({ label, value }: { label: string; value: number }) {
  return (
    <div>
      <dt className="text-sm text-muted">{label}</dt>
      <dd className="text-2xl font-semibold tabular-nums">{numberFormatter.format(value)}</dd>
    </div>
  );
}

/** LGPD: Nuvemshop forwards the shopper's request; delivering the data is up to the merchant. */
function DataRequests({ storeId }: { storeId: string }) {
  const [requests, setRequests] = React.useState<CustomerDataRequest[]>([]);
  const [failure, setFailure] = React.useState<string | null>(null);

  React.useEffect(() => {
    const controller = new AbortController();
    listDataRequests(storeId, controller.signal)
      .then(setRequests)
      .catch((error: unknown) => {
        if (!isAbort(error)) setFailure(errorMessage(error));
      });
    return () => controller.abort();
  }, [storeId]);

  async function handleDownload(request: CustomerDataRequest) {
    try {
      const data = await exportCustomerData(storeId, request.id);
      const url = URL.createObjectURL(
        new Blob([JSON.stringify(data, null, 2)], { type: "application/json" }),
      );
      const link = document.createElement("a");
      link.href = url;
      link.download = `cliente-${request.customerId}.json`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (error) {
      toast.error(errorMessage(error));
    }
  }

  if (failure) {
    return (
      <Alert variant="warning" title="Não foi possível carregar os pedidos de dados.">
        {failure}
      </Alert>
    );
  }
  if (requests.length === 0) return null;

  return (
    <Card>
      <CardHeader>
        <CardTitle>Pedidos de dados de clientes</CardTitle>
        <CardDescription>
          Estes clientes pediram uma cópia dos dados deles. Baixe o arquivo e envie a cada um.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ul className="flex flex-col divide-y divide-border">
          {requests.map((request) => (
            <li
              key={request.id}
              className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
            >
              <span>
                Cliente {request.customerId}
                <span className="block text-muted">
                  Pedido em {formatDateTime(request.requestedAt)}
                </span>
              </span>
              <Button variant="outline" size="sm" onClick={() => void handleDownload(request)}>
                <Download aria-hidden /> Baixar dados
              </Button>
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}
