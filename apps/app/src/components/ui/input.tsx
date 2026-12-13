import * as React from "react";
import { classNames } from "@/lib/utils";

export function Input({ className, type = "text", ...props }: React.ComponentProps<"input">) {
  return (
    <input
      type={type}
      className={classNames(
        "flex h-10 w-full rounded-md border border-input bg-surface-sunken px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted/70",
        "focus-visible:border-primary focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-ring/60",
        "disabled:cursor-not-allowed disabled:opacity-50",
        "aria-invalid:border-danger aria-invalid:focus-visible:outline-danger/60",
        className,
      )}
      {...props}
    />
  );
}
