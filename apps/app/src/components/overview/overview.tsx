"use client";

import { ArrowRight, Store } from "lucide-react";
import Link from "next/link";
import { useApiHealth } from "@/components/layout/api-status";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";
import { useAuth } from "@/lib/auth/auth-provider";
import { ROLE_LABELS } from "@/lib/labels";
import { EmailNotVerifiedAlert } from "@/components/stores/create-store-form";
import { ACTIVATE_HOME } from "@/lib/routes";

function firstName(name: string | undefined): string {
  return name?.trim().split(/\s+/)[0] ?? "";
}

function HealthCard() {
  const state = useApiHealth();
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Status da plataforma</CardTitle>
        <CardDescription>Conexão do painel com a API da VitrineIA.</CardDescription>
      </CardHeader>
      <CardContent>
        {state.kind === "loading" ? (
          <Skeleton className="h-6 w-32" />
        ) : state.kind === "ok" ? (
          <div className="flex flex-wrap gap-2">
            <Badge variant="success">API online</Badge>
            <Badge variant="muted">Banco: {state.health.database}</Badge>
            <Badge variant="muted">Runtime: {state.health.runtime}</Badge>
          </div>
        ) : (
          <Badge variant="danger">API indisponível</Badge>
        )}
      </CardContent>
    </Card>
  );
}

export function Overview() {
  const { user, activeStore, stores } = useAuth();
  const name = firstName(user?.name);

  return (
    <>
      <PageHeader
        title={name ? `Olá, ${name}!` : "Olá!"}
        description="Aqui você acompanha o que está acontecendo com a sua loja."
      />
      <div className="grid gap-6 lg:grid-cols-3">
        {stores.length === 0 ? (
          <Card className="relative overflow-hidden lg:col-span-2">
            <div
              aria-hidden
              className="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-primary/15 blur-3xl"
            />
            <CardHeader>
              <span className="mb-2 flex size-11 items-center justify-center rounded-lg bg-primary/15">
                <Store className="size-5 text-primary" aria-hidden />
              </span>
              <CardTitle className="text-xl">Boas-vindas à VitrineIA</CardTitle>
              <CardDescription className="max-w-lg">
                Crie sua loja para começar. Depois você conecta a Nuvemshop, convida sua equipe e
                passa a ver as oportunidades da sua base de clientes.
              </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
              {user && !user.emailVerified ? <EmailNotVerifiedAlert email={user.email} /> : null}
              <Button asChild size="lg" className="self-start">
                <Link href="/lojas/nova">
                  Crie sua loja <ArrowRight aria-hidden />
                </Link>
              </Button>
            </CardContent>
          </Card>
        ) : (
          <Card className="lg:col-span-2">
            <CardHeader>
              <CardTitle className="text-xl">{activeStore?.storeName}</CardTitle>
              <CardDescription>
                Você é {activeStore ? ROLE_LABELS[activeStore.role].toLowerCase() : "membro"} desta
                loja. Os indicadores aparecem aqui assim que a integração com a loja estiver ativa.
              </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-3">
              <Button asChild variant="secondary">
                <Link href="/configuracoes/integracoes">Conexão com a Nuvemshop</Link>
              </Button>
              <Button asChild variant="outline">
                <Link href="/configuracoes/equipe">Ver equipe</Link>
              </Button>
              <Button asChild variant="outline">
                <Link href={ACTIVATE_HOME}>Oportunidades do Activate</Link>
              </Button>
            </CardContent>
          </Card>
        )}
        <HealthCard />
      </div>
    </>
  );
}
