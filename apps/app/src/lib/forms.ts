import { z } from "zod";
import { isApiError } from "@/lib/api/errors";

export type FieldErrors = Record<string, string[]>;

/** Valida com zod e devolve `{ data }` ou `{ errors }` por campo. */
export function validate<S extends z.ZodType>(
  schema: S,
  input: unknown,
): { data: z.infer<S>; errors: null } | { data: null; errors: FieldErrors } {
  const result = schema.safeParse(input);
  if (result.success) return { data: result.data, errors: null };
  const flat = z.flattenError(result.error);
  const errors: FieldErrors = {};
  for (const [key, messages] of Object.entries(
    flat.fieldErrors as Record<string, string[] | undefined>,
  )) {
    if (messages?.length) errors[key] = messages;
  }
  if (flat.formErrors.length) errors._form = flat.formErrors;
  return { data: null, errors };
}

/** `details` de um 422 (`validation_failed`) para exibir por campo. */
export function apiFieldErrors(error: unknown): FieldErrors {
  return isApiError(error) ? error.details : {};
}

export function formValues(form: HTMLFormElement): Record<string, string> {
  const out: Record<string, string> = {};
  new FormData(form).forEach((value, key) => {
    if (typeof value === "string") out[key] = value;
  });
  return out;
}

// Schemas reaproveitados (limites do contrato).
export const emailSchema = z
  .string()
  .trim()
  .min(1, "Informe seu e-mail.")
  .pipe(z.email("Informe um e-mail válido."));

export const newPasswordSchema = z
  .string()
  .min(8, "A senha precisa ter pelo menos 8 caracteres.")
  .max(4096, "Senha longa demais.");

export const nameSchema = z
  .string()
  .trim()
  .min(2, "Informe pelo menos 2 caracteres.")
  .max(120, "Use no máximo 120 caracteres.");
