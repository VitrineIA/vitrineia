"use client";

import { useRouter, useSearchParams } from "next/navigation";
import * as React from "react";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { FormField } from "@/components/ui/form-field";
import { isApiError } from "@/lib/api/errors";
import { useAuth } from "@/lib/auth/auth-provider";
import { safeRedirect } from "@/lib/utils";

export function LoginForm() {
  const { login } = useAuth();
  const router = useRouter();
  const searchParams = useSearchParams();
  const [error, setError] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState(false);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    setPending(true);
    setError(null);
    try {
      await login(String(form.get("email") ?? ""), String(form.get("password") ?? ""));
      router.replace(safeRedirect(searchParams.get("redirectTo")));
    } catch (err) {
      setError(isApiError(err) ? err.message : "Não foi possível entrar. Tente novamente.");
      setPending(false);
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-col gap-1">
        <h1 className="text-2xl font-bold">Entrar</h1>
        <p className="text-sm text-muted">Acesse o painel da sua loja.</p>
      </div>
      {error ? <Alert variant="danger" title={error} /> : null}
      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        <FormField label="E-mail" name="email" type="email" autoComplete="email" required />
        <FormField
          label="Senha"
          name="password"
          type="password"
          autoComplete="current-password"
          required
        />
        <Button type="submit" size="lg" loading={pending}>
          Entrar
        </Button>
      </form>
    </div>
  );
}
