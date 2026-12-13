import { render } from "@testing-library/react";
import type * as React from "react";
import { Toaster } from "@/components/ui/sonner";
import { AuthProvider, MockAuthProvider, type AuthContextValue } from "@/lib/auth/auth-provider";

/** Renderiza com um estado de auth pronto (sem rede) e o Toaster. */
export function renderWithAuth(ui: React.ReactElement, value: Partial<AuthContextValue> = {}) {
  return render(
    <MockAuthProvider value={value}>
      {ui}
      <Toaster />
    </MockAuthProvider>,
  );
}

/** Renderiza com o AuthProvider real (use `mockApi` para o refresh e o /api/me). */
export function renderWithRealAuth(ui: React.ReactElement) {
  return render(
    <AuthProvider>
      {ui}
      <Toaster />
    </AuthProvider>,
  );
}
