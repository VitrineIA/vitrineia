"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import * as React from "react";
import { PageHeader } from "@/components/page-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { toast } from "@/components/ui/sonner";
import { connectStore, storeIdFromState } from "@/lib/api/nuvemshop";
import { useAuth } from "@/lib/auth/auth-provider";
import { errorMessage } from "@/lib/messages";
import { INTEGRATIONS_PATH } from "@/lib/routes";

/**
 * Where Nuvemshop sends the merchant back, with `code` and `state`. The connection is finished here, with the
 * merchant's session, so that nobody can attach their store to someone else's account (ADR 0014).
 */
export function NuvemshopReturn() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const { setActiveStore } = useAuth();
  const code = searchParams.get("code");
  const state = searchParams.get("state");
  const [failure, setFailure] = React.useState<string | null>(null);
  const started = React.useRef(false);

  React.useEffect(() => {
    // The code works only once: React may run the effect twice in development.
    if (started.current || !code || !state) return;
    started.current = true;
    const storeId = storeIdFromState(state);
    connectStore(storeId, { code, state })
      .then(() => {
        setActiveStore(storeId);
        toast.success("Nuvemshop conectada. A importação já começou.");
        router.replace(INTEGRATIONS_PATH);
      })
      .catch((error: unknown) => setFailure(errorMessage(error)));
  }, [code, state, router, setActiveStore]);

  if (code && state && !failure) {
    return (
      <div role="status" aria-label="Conectando a Nuvemshop">
        <PageHeader
          title="Conectando sua loja…"
          description="Estamos confirmando a autorização com a Nuvemshop."
        />
        <Skeleton className="h-32 w-full" />
      </div>
    );
  }

  return (
    <>
      <PageHeader title="Conexão com a Nuvemshop" />
      <div className="flex flex-col items-start gap-4">
        <Alert variant="warning" title="A conexão não foi concluída.">
          {failure ??
            "Comece a conexão por aqui, na tela de integrações, para sabermos qual loja conectar."}
        </Alert>
        <Button asChild>
          <Link href={INTEGRATIONS_PATH}>Ir para integrações</Link>
        </Button>
      </div>
    </>
  );
}
