import { render } from "@testing-library/react";
import type * as React from "react";
import { Toaster } from "@/components/ui/sonner";
import { AuthProvider, MockAuthProvider, type AuthContextValue } from "@/lib/auth/auth-provider";

/** Renderiza com um estado de auth pronto (sem rede) e o Toaster. */
export function renderWithAuth(element: React.ReactElement, value: Partial<AuthContextValue> = {}) {
  return render(
    <MockAuthProvider value={value}>
      {element}
      <Toaster />
    </MockAuthProvider>,
  );
}

/** Renderiza com o AuthProvider real (use `mockApi` para o refresh e o /api/me). */
export function renderWithRealAuth(element: React.ReactElement) {
  return render(
    <AuthProvider>
      {element}
      <Toaster />
    </AuthProvider>,
  );
}
