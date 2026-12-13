"use client";

import * as React from "react";
import { Button } from "@/components/ui/button";
import { toast } from "@/components/ui/sonner";
import { getGoogleAuthUrl } from "@/lib/api/google";
import type { GoogleIntent } from "@/lib/api/types";
import { errorMessage } from "@/lib/messages";
import { AUTH_REDIRECT_KEY, preferences } from "@/lib/storage";
import { safeRedirect } from "@/lib/utils";

function GoogleIcon() {
  return (
    <svg viewBox="0 0 24 24" aria-hidden className="size-4">
      <path
        fill="#4285F4"
        d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.4h6.5a5.6 5.6 0 0 1-2.4 3.6v3h3.9c2.3-2.1 3.5-5.2 3.5-8.7z"
      />
      <path
        fill="#34A853"
        d="M12 24c3.2 0 6-1.1 8-2.9l-3.9-3c-1.1.7-2.5 1.2-4.1 1.2-3.1 0-5.8-2.1-6.7-5H1.3v3.1A12 12 0 0 0 12 24z"
      />
      <path fill="#FBBC05" d="M5.3 14.3a7.2 7.2 0 0 1 0-4.6V6.6h-4a12 12 0 0 0 0 10.8l4-3.1z" />
      <path
        fill="#EA4335"
        d="M12 4.8c1.8 0 3.3.6 4.6 1.8l3.4-3.4A12 12 0 0 0 1.3 6.6l4 3.1c.9-2.8 3.6-4.9 6.7-4.9z"
      />
    </svg>
  );
}

export interface GoogleButtonProperties {
  intent?: GoogleIntent;
  invitationToken?: string;
  redirectTo?: string;
  label?: string;
  className?: string;
}

/**
 * Pede a URL de autorização à API e leva o navegador ao Google.
 * O retorno chega em `/auth/callback` (ver docs/architecture/frontend.md).
 */
export function GoogleButton({
  intent = "login",
  invitationToken,
  redirectTo,
  label = "Entrar com Google",
  className,
}: GoogleButtonProperties) {
  const [pending, setPending] = React.useState(false);

  async function handleClick() {
    setPending(true);
    const target = safeRedirect(redirectTo);
    try {
      preferences.set(AUTH_REDIRECT_KEY, target);
      const url = await getGoogleAuthUrl({ intent, invitationToken, redirectTo: target });
      window.location.assign(url);
    } catch (error) {
      preferences.set(AUTH_REDIRECT_KEY, null);
      toast.error(errorMessage(error));
      setPending(false);
    }
  }

  return (
    <Button
      type="button"
      variant="secondary"
      size="lg"
      className={className}
      loading={pending}
      onClick={() => void handleClick()}
    >
      {pending ? null : <GoogleIcon />}
      {label}
    </Button>
  );
}

export function OrDivider() {
  return (
    <div className="flex items-center gap-3 text-xs text-muted" role="separator">
      <span className="h-px flex-1 bg-border" />
      ou
      <span className="h-px flex-1 bg-border" />
    </div>
  );
}
