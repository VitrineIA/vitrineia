"use client";

import { AlertTriangle, MailOpen, Users, XCircle } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import * as React from "react";
import { AuthHeader } from "@/components/auth/auth-header";
import { GoogleButton, OrDivider } from "@/components/auth/google-button";
import { Alert } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { toast } from "@/components/ui/sonner";
import { isApiErrorCode } from "@/lib/api/errors";
import { acceptInvitation, getInvitationPreview } from "@/lib/api/invitations";
import type { InvitationPreview } from "@/lib/api/types";
import { useAuth } from "@/lib/auth/auth-provider";
import { ROLE_LABELS } from "@/lib/labels";
import { errorMessage } from "@/lib/messages";
import { formatDate, withQuery } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

type PreviewState =
  | { kind: "loading" }
  | { kind: "ready"; preview: InvitationPreview }
  | { kind: "not_found" }
  | { kind: "error"; message: string };

const UNAVAILABLE: Record<string, { title: string; description: string }> = {
  expired: {
    title: "Este convite expirou",
    description: "Convites valem por 7 dias. Peça um novo convite a quem convidou você.",
  },
  revoked: {
    title: "Este convite foi cancelado",
    description:
      "Quem convidou você cancelou este convite. Fale com a loja se achar que é um engano.",
  },
  accepted: {
    title: "Este convite já foi aceito",
    description: "Se foi você, é só entrar para acessar a loja.",
  },
};

export function InvitationView({ token }: { token: string }) {
  const [state, setState] = React.useState<PreviewState>({ kind: "loading" });

  React.useEffect(() => {
    const controller = new AbortController();
    getInvitationPreview(token, controller.signal)
      .then((preview) => setState({ kind: "ready", preview }))
      .catch((error: unknown) => {
        if (error instanceof DOMException && error.name === "AbortError") return;
        if (isApiErrorCode(error, "not_found")) setState({ kind: "not_found" });
        else setState({ kind: "error", message: errorMessage(error) });
      });
    return () => controller.abort();
  }, [token]);

  if (state.kind === "loading") {
    return (
      <div className="flex flex-col gap-4" role="status" aria-label="Carregando convite">
        <Skeleton className="h-8 w-2/3" />
        <Skeleton className="h-24 w-full" />
        <Skeleton className="h-11 w-full" />
      </div>
    );
  }

  if (state.kind === "not_found") {
    return (
      <div className="flex flex-col gap-6">
        <AuthHeader
          icon={XCircle}
          title="Convite não encontrado"
          description="O link pode estar incompleto ou o convite foi substituído por um novo. Confira o e-mail mais recente."
        />
        <Button asChild variant="secondary" size="lg">
          <Link href="/login">Ir para o login</Link>
        </Button>
      </div>
    );
  }

  if (state.kind === "error") {
    return (
      <Alert variant="danger" title="Não foi possível carregar o convite.">
        {state.message}
      </Alert>
    );
  }

  const { preview } = state;
  if (preview.status !== "pending") {
    const info = UNAVAILABLE[preview.status] ?? UNAVAILABLE.revoked!;
    return (
      <div className="flex flex-col gap-6">
        <AuthHeader icon={AlertTriangle} title={info.title} description={info.description} />
        <Button asChild variant="secondary" size="lg">
          <Link href="/login">Ir para o login</Link>
        </Button>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        icon={MailOpen}
        title={`Convite para ${preview.storeName}`}
        description="Você foi convidado para fazer parte da equipe desta loja na VitrineIA."
      />
      <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg border border-border bg-surface p-4 text-sm">
        <dt className="text-muted">Loja</dt>
        <dd className="font-medium">{preview.storeName}</dd>
        <dt className="text-muted">E-mail</dt>
        <dd className="font-medium break-all">{preview.email}</dd>
        <dt className="text-muted">Papel</dt>
        <dd>
          <Badge variant={preview.role === "owner" ? "primary" : "accent"}>
            {ROLE_LABELS[preview.role]}
          </Badge>
        </dd>
        <dt className="text-muted">Válido até</dt>
        <dd>{formatDate(preview.expiresAt)}</dd>
      </dl>
      <InvitationActions token={token} preview={preview} />
    </div>
  );
}

function InvitationActions({ token, preview }: { token: string; preview: InvitationPreview }) {
  const { status, user, logout, reloadMe, setActiveStore } = useAuth();
  const router = useRouter();
  const [pending, setPending] = React.useState(false);
  const [error, setError] = React.useState<string | null>(null);
  const invitePath = `/convite/${token}`;

  if (status === "loading") return <Skeleton className="h-11 w-full" />;

  if (status === "unauthenticated") {
    const loginHref = withQuery("/login", { redirectTo: invitePath, email: preview.email });
    const registerHref = withQuery("/cadastro", { invitationToken: token, email: preview.email });
    return (
      <div className="flex flex-col gap-4">
        <p className="text-sm text-muted">
          {preview.accountExists
            ? "Entre com a conta deste e-mail para aceitar o convite."
            : "Crie sua conta com este e-mail para aceitar o convite."}
        </p>
        <Button asChild size="lg">
          <Link href={preview.accountExists ? loginHref : registerHref}>
            {preview.accountExists ? "Entrar para aceitar" : "Criar conta e aceitar"}
          </Link>
        </Button>
        <OrDivider />
        <GoogleButton
          label="Continuar com Google"
          invitationToken={token}
          redirectTo={invitePath}
        />
        <p className="text-center text-sm text-muted">
          {preview.accountExists ? "Ainda não tem conta? " : "Já tem conta? "}
          <Link
            href={preview.accountExists ? registerHref : loginHref}
            className="font-medium text-primary hover:underline"
          >
            {preview.accountExists ? "Criar conta" : "Entrar"}
          </Link>
        </p>
      </div>
    );
  }

  const mismatch = user && user.email.toLowerCase() !== preview.email.toLowerCase();

  async function accept() {
    setPending(true);
    setError(null);
    try {
      const membership = await acceptInvitation(token);
      await reloadMe();
      setActiveStore(membership.storeId);
      toast.success(`Você agora faz parte da equipe de ${membership.storeName}.`);
      router.replace(DASHBOARD_HOME);
    } catch (error) {
      if (isApiErrorCode(error, "already_member")) {
        await reloadMe();
        toast.info("Você já faz parte desta loja.");
        router.replace(DASHBOARD_HOME);
        return;
      }
      setError(errorMessage(error));
      setPending(false);
    }
  }

  async function switchAccount() {
    await logout();
    router.replace(withQuery("/login", { redirectTo: invitePath, email: preview.email }));
  }

  if (mismatch) {
    return (
      <div className="flex flex-col gap-4">
        <Alert variant="warning" title="Este convite é para outro e-mail">
          Você está conectado como <strong className="text-foreground">{user.email}</strong>, mas o
          convite foi enviado para <strong className="text-foreground">{preview.email}</strong>.
        </Alert>
        <Button size="lg" onClick={() => void switchAccount()}>
          Entrar com outra conta
        </Button>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-4">
      {error ? <Alert variant="danger" title={error} /> : null}
      <Button size="lg" loading={pending} onClick={() => void accept()}>
        <Users aria-hidden /> Aceitar convite
      </Button>
      <p className="text-center text-xs text-muted">Conectado como {user?.email}</p>
    </div>
  );
}
