"use client";

import { MailCheck } from "lucide-react";
import Link from "next/link";
import * as React from "react";
import { z } from "zod";
import { AuthHeader } from "@/components/auth/auth-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { FormField } from "@/components/ui/form-field";
import { forgotPassword } from "@/lib/api/auth";
import { apiFieldErrors, emailSchema, formValues, validate, type FieldErrors } from "@/lib/forms";
import { errorMessage } from "@/lib/messages";

const schema = z.object({ email: emailSchema });

export function ForgotPasswordForm() {
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [sentTo, setSentTo] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState(false);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const { data, errors: invalid } = validate(schema, formValues(event.currentTarget));
    setFormError(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await forgotPassword(data.email);
      setSentTo(data.email);
    } catch (error) {
      setErrors(apiFieldErrors(error));
      setFormError(errorMessage(error));
    } finally {
      setPending(false);
    }
  }

  if (sentTo) {
    return (
      <div className="flex flex-col gap-6">
        <AuthHeader
          icon={MailCheck}
          title="Confira seu e-mail"
          description={
            <>
              Se existir uma conta com <strong className="text-foreground">{sentTo}</strong>, você
              vai receber um link para criar uma nova senha. O link expira em pouco tempo.
            </>
          }
        />
        <Button asChild variant="secondary" size="lg">
          <Link href="/login">Voltar para o login</Link>
        </Button>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        title="Esqueci a senha"
        description="Informe o e-mail da sua conta e enviaremos um link para criar uma nova senha."
      />
      {formError ? <Alert variant="danger" title={formError} /> : null}
      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        <FormField
          label="E-mail"
          name="email"
          type="email"
          autoComplete="email"
          error={errors.email}
        />
        <Button type="submit" size="lg" loading={pending}>
          Enviar link
        </Button>
      </form>
      <p className="text-center text-sm text-muted">
        Lembrou?{" "}
        <Link href="/login" className="font-medium text-primary hover:underline">
          Voltar para o login
        </Link>
      </p>
    </div>
  );
}
