"use client";

import { usePathname, useRouter } from "next/navigation";
import * as React from "react";
import { BrandMark } from "@/components/layout/brand";
import { useAuth } from "@/lib/auth/auth-provider";
import { DASHBOARD_HOME } from "@/lib/routes";

function FullScreenLoader() {
  return (
    <div className="flex min-h-dvh flex-col items-center justify-center gap-4" role="status">
      <BrandMark size={48} className="animate-pulse" />
      <span className="text-sm text-muted">Carregando sua conta…</span>
    </div>
  );
}

/**
 * Guarda de rota da área logada (client-side). Sem sessão, manda para /login?redirectTo=<rota atual>.
 * Esconder a tela é conveniência: os dados só vêm da API com Bearer válido.
 */
export function RequireAuth({ children }: { children: React.ReactNode }) {
  const { status } = useAuth();
  const router = useRouter();
  const pathname = usePathname() ?? "/";

  React.useEffect(() => {
    if (status === "unauthenticated") {
      const target =
        pathname && pathname !== DASHBOARD_HOME
          ? `?redirectTo=${encodeURIComponent(pathname)}`
          : "";
      router.replace(`/login${target}`);
    }
  }, [status, pathname, router]);

  if (status !== "authenticated") return <FullScreenLoader />;
  return <>{children}</>;
}
