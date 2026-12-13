import * as React from "react";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { classNames } from "@/lib/utils";

export interface FormFieldProperties extends React.ComponentProps<typeof Input> {
  label: string;
  name: string;
  error?: string | string[];
  hint?: string;
}

/** Label + Input + mensagem de erro acessível (aria-invalid / aria-describedby). */
export function FormField({
  label,
  name,
  error,
  hint,
  id,
  className,
  ...props
}: FormFieldProperties) {
  const inputId = id ?? `field-${name}`;
  const errors = Array.isArray(error) ? error : error ? [error] : [];
  const errorId = `${inputId}-error`;
  const hintId = `${inputId}-hint`;
  const describedBy = [errors.length ? errorId : null, hint ? hintId : null]
    .filter(Boolean)
    .join(" ");
  return (
    <div className={classNames("flex flex-col gap-2", className)}>
      <Label htmlFor={inputId}>{label}</Label>
      <Input
        id={inputId}
        name={name}
        aria-invalid={errors.length > 0 || undefined}
        aria-describedby={describedBy || undefined}
        {...props}
      />
      {hint && errors.length === 0 ? (
        <p id={hintId} className="text-xs text-muted">
          {hint}
        </p>
      ) : null}
      {errors.length > 0 ? (
        <p id={errorId} className="text-xs text-danger-text">
          {errors.join(" ")}
        </p>
      ) : null}
    </div>
  );
}
