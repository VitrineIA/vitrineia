"use client";

import { MailWarning, Store } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import * as React from "react";
import { z } from "zod";
import { PageHeader } from "@/components/page-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { FormField } from "@/components/ui/form-field";
import { toast } from "@/components/ui/sonner";
import { isApiErrorCode } from "@/lib/api/errors";
import { createStore } from "@/lib/api/stores";
import { useAuth } from "@/lib/auth/auth-provider";
import { apiFieldErrors, formValues, nameSchema, validate, type FieldErrors } from "@/lib/forms";
import { errorMessage } from "@/lib/messages";
import { withQuery } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

const schema = z.object({ name: nameSchema });

export function EmailNotVerifiedAlert({ email }: { email: string }) {
  return (
    <Alert variant="warning" title="Confirme seu e-mail para criar a loja">
      Enviamos um link de confirmação para <strong className="text-foreground">{email}</strong>.{" "}
      <Link href={withQuery("/verificar-email", { email })}>Reenviar e-mail</Link>
    </Alert>
  );
}

export function CreateStoreForm() {
  const { user, stores, reloadMe, setActiveStore } = useAuth();
  const router = useRouter();
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [blocked, setBlocked] = React.useState(false);
  const [pending, setPending] = React.useState(false);
  const notVerified = blocked || user?.emailVerified === false;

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
      const store = await createStore(data.name);
      await reloadMe();
      setActiveStore(store.id);
      toast.success(`Loja ${store.name} criada. Você é o proprietário.`);
      router.replace(DASHBOARD_HOME);
    } catch (error) {
      if (isApiErrorCode(error, "email_not_verified")) setBlocked(true);
      else setFormError(errorMessage(error));
      setErrors(apiFieldErrors(error));
      setPending(false);
    }
  }

  return (
    <>
      <PageHeader
        title={stores.length ? "Criar outra loja" : "Crie sua loja"}
        description="Você vira proprietário da loja e pode convidar sua equipe depois."
      />
      <Card className="max-w-xl">
        <CardHeader>
          <span className="mb-2 flex size-11 items-center justify-center rounded-lg bg-primary/15">
            {notVerified ? (
              <MailWarning className="size-5 text-warning" aria-hidden />
            ) : (
              <Store className="size-5 text-primary" aria-hidden />
            )}
          </span>
          <CardTitle>Dados da loja</CardTitle>
          <CardDescription>Use o nome que seus clientes conhecem.</CardDescription>
        </CardHeader>
        <CardContent className="flex flex-col gap-4">
          {notVerified && user ? <EmailNotVerifiedAlert email={user.email} /> : null}
          {formError ? <Alert variant="danger" title={formError} /> : null}
          <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
            <FormField
              label="Nome da loja"
              name="name"
              placeholder="Ex.: Ateliê da Ana"
              error={errors.name}
              disabled={notVerified}
            />
            <Button type="submit" size="lg" loading={pending} disabled={notVerified}>
              Criar loja
            </Button>
          </form>
        </CardContent>
      </Card>
    </>
  );
}
