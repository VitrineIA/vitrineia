import { api } from "./client";
import type { Health } from "./types";

export function getHealth(signal?: AbortSignal): Promise<Health> {
  return api.get<Health>("/health", { auth: false, signal });
}
