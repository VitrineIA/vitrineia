"use client";

import * as React from "react";
import { getHealth } from "@/lib/api/health";
import type { Health } from "@/lib/api/types";
import { classNames } from "@/lib/utils";

type State = { kind: "loading" } | { kind: "ok"; health: Health } | { kind: "down" };

export function useApiHealth(): State {
  const [state, setState] = React.useState<State>({ kind: "loading" });
  React.useEffect(() => {
    const controller = new AbortController();
    getHealth(controller.signal)
      .then((health) => setState({ kind: health.status === "ok" ? "ok" : "down", health }))
      .catch((error: unknown) => {
        if (error instanceof DOMException && error.name === "AbortError") return;
        setState({ kind: "down" });
      });
    return () => controller.abort();
  }, []);
  return state;
}

const LABELS = { loading: "Verificando API…", ok: "API online", down: "API indisponível" } as const;

/** Indicador compacto do `GET /health` da API. */
export function ApiStatus({ className }: { className?: string }) {
  const state = useApiHealth();
  return (
    <p
      role="status"
      className={classNames("inline-flex items-center gap-2 text-xs text-muted", className)}
      title={
        state.kind === "ok"
          ? `Banco: ${state.health.database} · Runtime: ${state.health.runtime}`
          : undefined
      }
    >
      <span
        aria-hidden
        className={classNames(
          "size-2 rounded-full",
          state.kind === "ok" && "bg-success",
          state.kind === "down" && "bg-danger",
          state.kind === "loading" && "animate-pulse bg-muted",
        )}
      />
      {LABELS[state.kind]}
    </p>
  );
}
