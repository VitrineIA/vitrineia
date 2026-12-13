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
import { register } from "@/lib/api/auth";
import { isApiErrorCode } from "@/lib/api/errors";
import { useAuth } from "@/lib/auth/auth-provider";
import {
  apiFieldErrors,
  emailSchema,
  formValues,
  nameSchema,
  newPasswordSchema,
  validate,
  type FieldErrors,
} from "@/lib/forms";
import { errorMessage } from "@/lib/messages";
import { safeRedirect, withQuery } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

const schema = z
  .object({
    name: nameSchema,
    email: emailSchema,
    password: newPasswordSchema,
    passwordConfirmation: z.string(),
  })
  .refine((values) => values.password === values.passwordConfirmation, {
    path: ["passwordConfirmation"],
    message: "As senhas não conferem.",
  });

export function RegisterForm() {
  const { status } = useAuth();
  const router = useRouter();
  const searchParams = useSearchParams();
  const invitationToken = searchParams.get("invitationToken") ?? undefined;
  const redirectTo = safeRedirect(
    searchParams.get("redirectTo") ?? (invitationToken ? `/convite/${invitationToken}` : null),
  );

  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [emailTaken, setEmailTaken] = React.useState(false);
  const [pending, setPending] = React.useState(false);

  React.useEffect(() => {
    if (status === "authenticated") router.replace(redirectTo);
  }, [status, redirectTo, router]);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const { data, errors: invalid } = validate(schema, formValues(event.currentTarget));
    setFormError(null);
    setEmailTaken(false);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await register({
        name: data.name,
        email: data.email,
        password: data.password,
        invitationToken,
      });
      router.push(
        withQuery("/verificar-email", {
          email: data.email,
          redirectTo: redirectTo !== DASHBOARD_HOME ? redirectTo : null,
        }),
      );
    } catch (error) {
      setEmailTaken(isApiErrorCode(error, "email_taken"));
      setErrors(apiFieldErrors(error));
      setFormError(errorMessage(error));
      setPending(false);
    }
  }

  const loginHref = withQuery("/login", {
    redirectTo: redirectTo !== DASHBOARD_HOME ? redirectTo : null,
  });

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        title="Criar conta"
        description={
          invitationToken
            ? "Crie sua conta para aceitar o convite."
            : "Comece a vender mais para quem já conhece sua loja."
        }
      />

      {formError ? (
        <Alert variant="danger" title={formError}>
          {emailTaken ? (
            <span>
              <Link href={loginHref}>Entrar</Link> ou{" "}
              <Link href="/esqueci-senha">recuperar a senha</Link>.
            </span>
          ) : null}
        </Alert>
      ) : null}

      <GoogleButton
        label="Cadastrar com Google"
        redirectTo={redirectTo}
        invitationToken={invitationToken}
      />
      <OrDivider />

      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        <FormField label="Nome" name="name" autoComplete="name" error={errors.name} />
        <FormField
          label="E-mail"
          name="email"
          type="email"
          autoComplete="email"
          defaultValue={searchParams.get("email") ?? ""}
          error={errors.email}
        />
        <FormField
          label="Senha"
          name="password"
          type="password"
          autoComplete="new-password"
          hint="Mínimo de 8 caracteres."
          error={errors.password}
        />
        <FormField
          label="Confirme a senha"
          name="passwordConfirmation"
          type="password"
          autoComplete="new-password"
          error={errors.passwordConfirmation}
        />
        <Button type="submit" size="lg" loading={pending}>
          Criar conta
        </Button>
      </form>

      <p className="text-center text-sm text-muted">
        Já tem conta?{" "}
        <Link href={loginHref} className="font-medium text-primary hover:underline">
          Entrar
        </Link>
      </p>
    </div>
  );
}
