import { api } from "./client";
import type { CustomerDataRequest, DataEnvelope, StoreConnection } from "./types";

const connection = (storeId: string) =>
  `/api/stores/${encodeURIComponent(storeId)}/integrations/nuvemshop`;

export async function getConnection(
  storeId: string,
  signal?: AbortSignal,
): Promise<StoreConnection> {
  const response = await api.get<DataEnvelope<StoreConnection>>(connection(storeId), { signal });
  return response.data;
}

/** Nuvemshop page where the merchant authorizes the app. */
export async function startAuthorization(storeId: string): Promise<string> {
  const response = await api.post<{ url: string }>(`${connection(storeId)}/authorization`);
  return response.url;
}

export async function connectStore(
  storeId: string,
  input: { code: string; state: string },
): Promise<StoreConnection> {
  const response = await api.post<DataEnvelope<StoreConnection>>(connection(storeId), input);
  return response.data;
}

export function disconnectStore(storeId: string): Promise<void> {
  return api.delete<void>(connection(storeId));
}

export function synchronizeStore(storeId: string): Promise<void> {
  return api.post<void>(`${connection(storeId)}/synchronization`);
}

export async function listDataRequests(
  storeId: string,
  signal?: AbortSignal,
): Promise<CustomerDataRequest[]> {
  const response = await api.get<DataEnvelope<CustomerDataRequest[]>>(
    `${connection(storeId)}/data-requests`,
    { signal },
  );
  return response.data;
}

/** Everything VitrineIA holds about the shopper, to be handed over by the merchant. */
export async function exportCustomerData(storeId: string, requestId: string): Promise<unknown> {
  const response = await api.get<DataEnvelope<unknown>>(
    `${connection(storeId)}/data-requests/${encodeURIComponent(requestId)}`,
  );
  return response.data;
}

/** The API puts the store id at the start of `state`, so the return page knows which store to finish. */
export function storeIdFromState(state: string): string {
  return state.split(".")[0] ?? "";
}
