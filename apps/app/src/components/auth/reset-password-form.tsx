"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import * as React from "react";
import { z } from "zod";
import { AuthHeader } from "@/components/auth/auth-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { FormField } from "@/components/ui/form-field";
import { resetPassword } from "@/lib/api/auth";
import { isApiErrorCode } from "@/lib/api/errors";
import {
  apiFieldErrors,
  formValues,
  newPasswordSchema,
  validate,
  type FieldErrors,
} from "@/lib/forms";
import { errorMessage } from "@/lib/messages";

const schema = z
  .object({ password: newPasswordSchema, passwordConfirmation: z.string() })
  .refine((values) => values.password === values.passwordConfirmation, {
    path: ["passwordConfirmation"],
    message: "As senhas não conferem.",
  });

export function ResetPasswordForm() {
  const router = useRouter();
  const token = useSearchParams().get("token");
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [invalidToken, setInvalidToken] = React.useState(!token);
  const [pending, setPending] = React.useState(false);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!token) return;
    const { data, errors: invalid } = validate(schema, formValues(event.currentTarget));
    setFormError(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await resetPassword(token, data.password);
      router.replace("/login?aviso=senha-redefinida");
    } catch (error) {
      if (isApiErrorCode(error, "invalid_token")) setInvalidToken(true);
      setErrors(apiFieldErrors(error));
      setFormError(errorMessage(error));
      setPending(false);
    }
  }

  if (invalidToken) {
    return (
      <div className="flex flex-col gap-6">
        <AuthHeader title="Link inválido" />
        <Alert variant="danger" title="Este link é inválido, expirou ou já foi usado.">
          Peça um novo link para redefinir a senha.
        </Alert>
        <Button asChild size="lg">
          <Link href="/esqueci-senha">Pedir novo link</Link>
        </Button>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        title="Criar nova senha"
        description="Ao salvar, você será desconectado de todos os dispositivos."
      />
      {formError ? <Alert variant="danger" title={formError} /> : null}
      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        <FormField
          label="Nova senha"
          name="password"
          type="password"
          autoComplete="new-password"
          hint="Mínimo de 8 caracteres."
          error={errors.password}
        />
        <FormField
          label="Confirme a nova senha"
          name="passwordConfirmation"
          type="password"
          autoComplete="new-password"
          error={errors.passwordConfirmation}
        />
        <Button type="submit" size="lg" loading={pending}>
          Salvar nova senha
        </Button>
      </form>
    </div>
  );
}
