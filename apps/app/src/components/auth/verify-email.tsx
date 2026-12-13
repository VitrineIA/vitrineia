"use client";

import { CheckCircle2, MailCheck, XCircle } from "lucide-react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import * as React from "react";
import { z } from "zod";
import { AuthHeader } from "@/components/auth/auth-header";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { FormField } from "@/components/ui/form-field";
import { Skeleton } from "@/components/ui/skeleton";
import { resendVerification, verifyEmail } from "@/lib/api/auth";
import { useAuth } from "@/lib/auth/auth-provider";
import { emailSchema, formValues, validate, type FieldErrors } from "@/lib/forms";
import { errorMessage } from "@/lib/messages";
import { safeRedirect, withQuery } from "@/lib/utils";
import { DASHBOARD_HOME } from "@/lib/routes";

type VerifyState = { kind: "verifying" } | { kind: "success" } | { kind: "error"; message: string };

function ConfirmToken({ token, redirectTo }: { token: string; redirectTo: string }) {
  const { status, reloadMe } = useAuth();
  const [state, setState] = React.useState<VerifyState>({ kind: "verifying" });
  const started = React.useRef(false);

  React.useEffect(() => {
    // O token é de uso único: nunca verificar duas vezes (StrictMode roda efeitos em dobro).
    if (started.current) return;
    started.current = true;
    verifyEmail(token)
      .then(() => setState({ kind: "success" }))
      .catch((error: unknown) => setState({ kind: "error", message: errorMessage(error) }));
  }, [token]);

  React.useEffect(() => {
    if (state.kind === "success" && status === "authenticated") void reloadMe();
  }, [state.kind, status, reloadMe]);

  if (state.kind === "verifying") {
    return (
      <div className="flex flex-col gap-4" role="status" aria-label="Confirmando e-mail">
        <AuthHeader title="Confirmando seu e-mail…" />
        <Skeleton className="h-10 w-full" />
      </div>
    );
  }

  if (state.kind === "error") {
    return (
      <div className="flex flex-col gap-6">
        <AuthHeader icon={XCircle} title="Não foi possível confirmar" description={state.message} />
        <ResendForm />
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        icon={CheckCircle2}
        title="E-mail confirmado!"
        description="Sua conta está pronta. Agora você já pode criar sua loja."
      />
      {status === "authenticated" ? (
        <Button asChild size="lg">
          <Link href={redirectTo}>Continuar</Link>
        </Button>
      ) : (
        <Button asChild size="lg">
          <Link
            href={withQuery("/login", {
              aviso: "email-verificado",
              redirectTo: redirectTo !== DASHBOARD_HOME ? redirectTo : null,
            })}
          >
            Entrar
          </Link>
        </Button>
      )}
    </div>
  );
}

const resendSchema = z.object({ email: emailSchema });

function ResendForm({ defaultEmail = "" }: { defaultEmail?: string }) {
  const [errors, setErrors] = React.useState<FieldErrors>({});
  const [result, setResult] = React.useState<{ ok: boolean; message: string } | null>(null);
  const [pending, setPending] = React.useState(false);

  async function onSubmit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const { data, errors: invalid } = validate(resendSchema, formValues(event.currentTarget));
    setResult(null);
    if (!data) {
      setErrors(invalid);
      return;
    }
    setErrors({});
    setPending(true);
    try {
      await resendVerification(data.email);
      setResult({
        ok: true,
        message: "Se existir uma conta com este e-mail, enviamos um novo link de confirmação.",
      });
    } catch (error) {
      setResult({ ok: false, message: errorMessage(error) });
    } finally {
      setPending(false);
    }
  }

  return (
    <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
      {result ? <Alert variant={result.ok ? "success" : "danger"} title={result.message} /> : null}
      <FormField
        label="E-mail"
        name="email"
        type="email"
        autoComplete="email"
        defaultValue={defaultEmail}
        error={errors.email}
      />
      <Button type="submit" variant="secondary" loading={pending}>
        Reenviar e-mail de confirmação
      </Button>
    </form>
  );
}

export function VerifyEmail() {
  const searchParams = useSearchParams();
  const token = searchParams.get("token");
  const email = searchParams.get("email") ?? "";
  const redirectTo = safeRedirect(searchParams.get("redirectTo"));

  if (token) return <ConfirmToken token={token} redirectTo={redirectTo} />;

  return (
    <div className="flex flex-col gap-6">
      <AuthHeader
        icon={MailCheck}
        title="Verifique seu e-mail"
        description={
          email ? (
            <>
              Enviamos um link de confirmação para{" "}
              <strong className="text-foreground">{email}</strong>. Abra o e-mail e clique no link
              para ativar sua conta.
            </>
          ) : (
            "Enviamos um link de confirmação para o seu e-mail. Abra o e-mail e clique no link para ativar sua conta."
          )
        }
      />
      <p className="text-sm text-muted">Não chegou? Confira o spam ou peça um novo link.</p>
      <ResendForm defaultEmail={email} />
      <p className="text-center text-sm text-muted">
        Já confirmou?{" "}
        <Link
          href={withQuery("/login", {
            redirectTo: redirectTo !== DASHBOARD_HOME ? redirectTo : null,
            email,
          })}
          className="font-medium text-primary hover:underline"
        >
          Entrar
        </Link>
      </p>
    </div>
  );
}
