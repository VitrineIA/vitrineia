import type { ApiErrorCode, ClientErrorCode, ErrorBody } from "./types";

export type ErrorDetails = Record<string, string[]>;

/** Erro de API no formato `Error` do contrato: `{ error: { code, message, details? } }`. */
export class ApiError extends Error {
  readonly status: number;
  readonly code: ApiErrorCode | ClientErrorCode | (string & {});
  readonly details: ErrorDetails;

  constructor(
    status: number,
    code: ApiErrorCode | ClientErrorCode | (string & {}),
    message: string,
    details: ErrorDetails = {},
  ) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.code = code;
    this.details = details;
  }

  /** Primeira mensagem de erro de um campo (422 `validation_failed`). */
  fieldError(field: string): string | undefined {
    return this.details[field]?.[0];
  }
}

export function isApiError(error: unknown): error is ApiError {
  return error instanceof ApiError;
}

export function isApiErrorCode(error: unknown, ...codes: string[]): error is ApiError {
  return isApiError(error) && codes.includes(error.code);
}

function isErrorBody(value: unknown): value is ErrorBody {
  if (typeof value !== "object" || value === null || !("error" in value)) return false;
  const error = (value as { error: unknown }).error;
  return (
    typeof error === "object" &&
    error !== null &&
    typeof (error as { code?: unknown }).code === "string" &&
    typeof (error as { message?: unknown }).message === "string"
  );
}

function normalizeDetails(raw: unknown): ErrorDetails {
  if (typeof raw !== "object" || raw === null || Array.isArray(raw)) return {};
  const out: ErrorDetails = {};
  for (const [key, value] of Object.entries(raw as Record<string, unknown>)) {
    if (Array.isArray(value))
      out[key] = value.filter((item): item is string => typeof item === "string");
    else if (typeof value === "string") out[key] = [value];
  }
  return out;
}

const FALLBACK_MESSAGES: Record<number, string> = {
  400: "Requisição inválida.",
  401: "Sua sessão expirou. Entre novamente.",
  403: "Você não tem permissão para esta ação.",
  404: "Não encontrado.",
  409: "Conflito com o estado atual.",
  410: "Este recurso não está mais disponível.",
  422: "Verifique os dados informados.",
  429: "Muitas tentativas. Aguarde um pouco e tente de novo.",
};

/** Converte uma resposta HTTP de erro em `ApiError`, aceitando corpos fora do formato. */
export async function parseErrorResponse(response: Response): Promise<ApiError> {
  let body: unknown = null;
  try {
    const text = await response.text();
    body = text ? JSON.parse(text) : null;
  } catch {
    body = null;
  }
  if (isErrorBody(body)) {
    return new ApiError(
      response.status,
      body.error.code,
      body.error.message,
      normalizeDetails(body.error.details),
    );
  }
  const code =
    response.status === 401
      ? "unauthenticated"
      : response.status >= 500
        ? "internal_error"
        : "unknown_error";
  return new ApiError(
    response.status,
    code,
    FALLBACK_MESSAGES[response.status] ?? "Algo deu errado. Tente novamente em instantes.",
  );
}

export function networkError(): ApiError {
  return new ApiError(
    0,
    "network_error",
    "Não foi possível falar com a VitrineIA. Verifique sua conexão e tente de novo.",
  );
}
