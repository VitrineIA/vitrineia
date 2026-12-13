"use client";

import { CheckCircle2, KeyRound, Link2, MailWarning, Unlink } from "lucide-react";
import Link from "next/link";
import * as React from "react";
import { z } from "zod";
import { GoogleButton } from "@/components/auth/google-button";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { PageHeader } from "@/components/page-header";
import { Alert } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { FormField } from "@/components/ui/form-field";
import { toast } from "@/components/ui/sonner";
import { isApiErrorCode } from "@/lib/api/errors";
import { changePassword, unlinkGoogle } from "@/lib/api/me";
import { useAuth } from "@/lib/auth/auth-provider";
import { apiFieldErrors, newPasswordSchema, validate, type FieldErrors } from "@/lib/forms";
import { errorMessage } from "@/lib/messages";
import { formatDate, withQuery } from "@/lib/utils";

function ProfileCard() {
  const { user } = useAuth();
  if (!user) return null;
  return (
    <Card>
      <CardHeader>
        <CardTitle className="text-base">Perfil</CardTitle>
        <CardDescription>Seus dados de acesso à VitrineIA.</CardDescription>
      </CardHeader>
      <CardContent>
        <dl className="grid gap-4 text-sm sm:grid-cols-2">
          <div>
            <dt className="text-muted">Nome</dt>
            <dd className="font-medium">{user.name}</dd>
          </div>
          <div>
            <dt className="text-muted">E-mail</dt>
            <dd className="flex flex-wrap items-center gap-2 font-medium break-all">
              {user.email}
              {user.emailVerified ? (
                <Badge variant="success">
                  <CheckCircle2 className="size-3" aria-hidden /> Confirmado
                </Badge>
              ) : (
                <Badge variant="warning">
                  <MailWarning className="size-3" aria-hidden /> Não confirmado
                </Badge>
              )}
            </dd>
          </div>
          <div>
            <dt className="text-muted">Conta criada em</dt>
            <dd className="font-medium">{formatDate(user.createdAt)}</dd>
          </div>
        </dl>
        {!user.emailVerified ? (
          <p className="mt-4 text-sm text-muted">
            <Link
              href={withQuery("/verificar-email", { email: user.email })}
              className="text-primary hover:underline"
            >
              Reenviar e-mail de confirmação
            </Link>
          </p>
        ) : null}
      </CardContent>
    </Card>
  );
}

function PasswordCard() {
  const { user, reloadMe } = useAuth();
  const hasPassword = user?.hasPassword ?? false;
  const formReference = React.useRef<HTMLFormElement>(null);
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [formError, setFormError] = React.useState<string | null>(null);
  const [pending, setPending] = React.useState(false);

  const schema = React.useMemo(
    () =>
      z
        .object({
          currentPassword: hasPassword
            ? z.string().min(1, "Informe a senha atual.")
            : z.string().optional(),
          newPassword: newPasswordSchema,
          newPasswordConfirmation: z.string(),
        })
        .refine((values) => values.newPassword === values.newPasswordConfirmation, {
          path: ["newPasswordConfirmation"],
          message: "As senhas não conferem.",
        }),
    [hasPassword],
  );

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const { data, errors: invalid } = validate(schema, Object.fromEntries(form));
    setFormError(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await changePassword({
        currentPassword: hasPassword ? data.currentPassword : undefined,
        newPassword: data.newPassword,
      });
      formReference.current?.reset();
      toast.success(
        hasPassword
          ? "Senha alterada. As outras sessões foram encerradas."
          : "Senha definida. Agora você também pode entrar com e-mail e senha.",
      );
      await reloadMe();
    } catch (error) {
      if (isApiErrorCode(error, "invalid_credentials")) {
        setErrors({ currentPassword: ["Senha atual incorreta."] });
      } else {
        setErrors(apiFieldErrors(error));
        setFormError(errorMessage(error));
      }
    } finally {
      setPending(false);
    }
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <KeyRound className="size-4 text-primary" aria-hidden />
          {hasPassword ? "Alterar senha" : "Definir senha"}
        </CardTitle>
        <CardDescription>
          {hasPassword
            ? "Ao alterar, você continua conectado aqui e as outras sessões são encerradas."
            : "Você entra com o Google. Defina uma senha para ter um segundo método de acesso."}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          ref={formReference}
          onSubmit={onSubmit}
          className="flex max-w-md flex-col gap-4"
          noValidate
        >
          {formError ? <Alert variant="danger" title={formError} /> : null}
          {hasPassword ? (
            <FormField
              label="Senha atual"
              name="currentPassword"
              type="password"
              autoComplete="current-password"
              error={errors.currentPassword}
            />
          ) : null}
          <FormField
            label="Nova senha"
            name="newPassword"
            type="password"
            autoComplete="new-password"
            hint="Mínimo de 8 caracteres."
            error={errors.newPassword}
          />
          <FormField
            label="Confirme a nova senha"
            name="newPasswordConfirmation"
            type="password"
            autoComplete="new-password"
            error={errors.newPasswordConfirmation}
          />
          <Button type="submit" className="self-start" loading={pending}>
            {hasPassword ? "Alterar senha" : "Definir senha"}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}

function GoogleCard() {
  const { user, reloadMe } = useAuth();
  const [confirmOpen, setConfirmOpen] = React.useState(false);
  if (!user) return null;

  async function handleUnlink() {
    try {
      await unlinkGoogle();
      toast.success("Conta Google desvinculada.");
      setConfirmOpen(false);
      await reloadMe();
    } catch (error) {
      setConfirmOpen(false);
      toast.error(errorMessage(error));
    }
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <Link2 className="size-4 text-primary" aria-hidden /> Login com Google
        </CardTitle>
        <CardDescription>
          {user.googleLinked
            ? "Sua conta está vinculada ao Google."
            : "Vincule sua conta Google para entrar com um clique."}
        </CardDescription>
      </CardHeader>
      <CardContent className="flex flex-col gap-4">
        {user.googleLinked ? (
          <>
            <Badge variant="success" className="self-start">
              Vinculado
            </Badge>
            {!user.hasPassword ? (
              <Alert variant="info" title="O Google é seu único método de acesso">
                Defina uma senha acima antes de desvincular.
              </Alert>
            ) : null}
            <Button
              variant="outline"
              className="self-start"
              onClick={() => setConfirmOpen(true)}
              disabled={!user.hasPassword}
            >
              <Unlink aria-hidden /> Desvincular Google
            </Button>
          </>
        ) : (
          <GoogleButton
            intent="link"
            label="Vincular conta Google"
            redirectTo="/configuracoes/conta"
            className="self-start"
          />
        )}
      </CardContent>
      <ConfirmDialog
        open={confirmOpen}
        onOpenChange={setConfirmOpen}
        title="Desvincular Google"
        description="Você vai passar a entrar só com e-mail e senha. Pode vincular de novo quando quiser."
        confirmLabel="Desvincular"
        onConfirm={handleUnlink}
      />
    </Card>
  );
}

export function AccountPage() {
  return (
    <>
      <PageHeader title="Conta" description="Perfil, senha e métodos de acesso." />
      <div className="flex flex-col gap-6">
        <ProfileCard />
        <PasswordCard />
        <GoogleCard />
      </div>
    </>
  );
}
