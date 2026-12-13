import { api } from "./client";
import type { Me } from "./types";

export function getMe(signal?: AbortSignal): Promise<Me> {
  return api.get<Me>("/api/me", { signal });
}
