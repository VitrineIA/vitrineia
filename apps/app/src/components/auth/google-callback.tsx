"use client";

import { XCircle } from "lucide-react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import * as React from "react";
import { AuthHeader } from "@/components/auth/auth-header";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { toast } from "@/components/ui/sonner";
import { useAuth } from "@/lib/auth/auth-provider";
import { GOOGLE_ERROR_FALLBACK, GOOGLE_ERROR_MESSAGES } from "@/lib/labels";
import { AUTH_REDIRECT_KEY, preferences } from "@/lib/storage";
import { safeRedirect } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

/**
 * Retorno do Google: `/auth/callback?status=success|error&intent=login|link&reason=<code>&redirectTo=<path>`.
 * - login: a API já definiu o cookie de refresh; fazemos refresh + /api/me e seguimos.
 * - link: não há sessão nova, mas o token em memória se perdeu na navegação; o mesmo refresh + /api/me
 *   restaura a sessão existente e traz `googleLinked` atualizado.
 * `redirectTo` vem ecoado pela API; o valor guardado antes de sair é só fallback.
 */
export function GoogleCallback() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const { refresh } = useAuth();
  const status = searchParams.get("status");
  const reason = searchParams.get("reason") ?? "";
  const intent = searchParams.get("intent") === "link" ? "link" : "login";
  const [sessionMissing, setSessionMissing] = React.useState(false);
  const started = React.useRef(false);

  const fallback = intent === "link" ? "/configuracoes/conta" : DASHBOARD_HOME;
  const storedTarget = React.useMemo(() => preferences.get(AUTH_REDIRECT_KEY), []);
  const target = safeRedirect(searchParams.get("redirectTo") ?? storedTarget, fallback);

  React.useEffect(() => {
    if (started.current) return;
    started.current = true;
    preferences.set(AUTH_REDIRECT_KEY, null);
    if (status !== "success") return;
    void refresh().then((me) => {
      if (!me) {
        setSessionMissing(true);
        return;
      }
      if (intent === "link") toast.success("Conta Google vinculada.");
      router.replace(target);
    });
  }, [status, intent, refresh, router, target]);

  if (status === "success" && !sessionMissing) {
    return (
      <div className="flex flex-col gap-4" role="status" aria-label="Concluindo login">
        <AuthHeader
          title={intent === "link" ? "Vinculando sua conta Google…" : "Entrando com Google…"}
        />
        <Skeleton className="h-10 w-full" />
      </div>
    );
  }

  const message = sessionMissing
    ? {
        title: "Não encontramos sua sessão",
        description:
          "O Google confirmou seu acesso, mas a sessão não foi criada neste navegador. Verifique se os cookies estão permitidos e tente de novo.",
      }
    : (GOOGLE_ERROR_MESSAGES[reason] ?? GOOGLE_ERROR_FALLBACK);

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader icon={XCircle} title={message.title} description={message.description} />
      {intent === "link" ? (
        <Button asChild size="lg">
          <Link href="/configuracoes/conta">Voltar para a conta</Link>
        </Button>
      ) : (
        <div className="flex flex-col gap-3">
          <Button asChild size="lg">
            <Link href="/login">Voltar para o login</Link>
          </Button>
          <Button asChild variant="ghost">
            <Link href="/cadastro">Criar conta com e-mail</Link>
          </Button>
        </div>
      )}
    </div>
  );
}
