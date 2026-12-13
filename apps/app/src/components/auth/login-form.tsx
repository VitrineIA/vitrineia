"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import * as React from "react";
import { z } from "zod";
import { AuthHeader } from "@/components/auth/auth-header";
import { GoogleButton, OrDivider } from "@/components/auth/google-button";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { FormField } from "@/components/ui/form-field";
import { isApiErrorCode } from "@/lib/api/errors";
import { useAuth } from "@/lib/auth/auth-provider";
import { apiFieldErrors, emailSchema, formValues, validate, type FieldErrors } from "@/lib/forms";
import { errorMessage } from "@/lib/messages";
import { safeRedirect, withQuery } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

const schema = z.object({
  email: emailSchema,
  password: z.string().min(1, "Informe sua senha."),
});

const NOTICES: Record<string, { title: string; text?: string }> = {
  "senha-redefinida": { title: "Senha redefinida.", text: "Entre com a nova senha." },
  "email-verificado": { title: "E-mail confirmado.", text: "Agora é só entrar." },
  "sessao-expirada": { title: "Sua sessão expirou.", text: "Entre novamente para continuar." },
};

export function LoginForm() {
  const { login, status } = useAuth();
  const router = useRouter();
  const searchParams = useSearchParams();
  const redirectTo = safeRedirect(searchParams.get("redirectTo"));
  const invitationToken = searchParams.get("invitationToken") ?? undefined;
  const notice = NOTICES[searchParams.get("aviso") ?? ""];

  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [unverifiedEmail, setUnverifiedEmail] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState(false);

  // Já logado? Vai direto para o destino.
  React.useEffect(() => {
    if (status === "authenticated" && !pending) router.replace(redirectTo);
  }, [status, pending, redirectTo, router]);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const { data, errors: invalid } = validate(schema, formValues(event.currentTarget));
    setFormError(null);
    setUnverifiedEmail(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await login(data.email, data.password);
      router.replace(redirectTo);
    } catch (error) {
      if (isApiErrorCode(error, "email_not_verified")) setUnverifiedEmail(data.email);
      setErrors(apiFieldErrors(error));
      setFormError(errorMessage(error));
      setPending(false);
    }
  }

  const registerHref = withQuery("/cadastro", {
    invitationToken,
    redirectTo: redirectTo !== DASHBOARD_HOME ? redirectTo : null,
  });

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader title="Entrar" description="Acesse o painel da sua loja." />

      {notice ? (
        <Alert variant="success" title={notice.title}>
          {notice.text}
        </Alert>
      ) : null}
      {formError ? (
        <Alert variant="danger" title={formError}>
          {unverifiedEmail ? (
            <Link href={withQuery("/verificar-email", { email: unverifiedEmail })}>
              Reenviar e-mail de confirmação
            </Link>
          ) : null}
        </Alert>
      ) : null}

      <GoogleButton redirectTo={redirectTo} invitationToken={invitationToken} />
      <OrDivider />

      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        <FormField
          label="E-mail"
          name="email"
          type="email"
          autoComplete="email"
          defaultValue={searchParams.get("email") ?? ""}
          error={errors.email}
        />
        <div className="flex flex-col gap-2">
          <FormField
            label="Senha"
            name="password"
            type="password"
            autoComplete="current-password"
            error={errors.password}
          />
          <Link href="/esqueci-senha" className="self-end text-sm text-primary hover:underline">
            Esqueci a senha
          </Link>
        </div>
        <Button type="submit" size="lg" loading={pending}>
          Entrar
        </Button>
      </form>

      <p className="text-center text-sm text-muted">
        Ainda não tem conta?{" "}
        <Link href={registerHref} className="font-medium text-primary hover:underline">
          Criar conta
        </Link>
      </p>
    </div>
  );
}
