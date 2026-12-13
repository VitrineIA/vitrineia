import { api } from "./client";
import type { DataEnvelope, Store } from "./types";

/** Quem cria vira Owner. Exige e-mail verificado (`email_not_verified`). */
export async function createStore(name: string): Promise<Store> {
  const response = await api.post<DataEnvelope<Store>>("/api/stores", { name });
  return response.data;
}

export async function getStore(storeId: string, signal?: AbortSignal): Promise<Store> {
  const response = await api.get<DataEnvelope<Store>>(
    `/api/stores/${encodeURIComponent(storeId)}`,
    {
      signal,
    },
  );
  return response.data;
}
