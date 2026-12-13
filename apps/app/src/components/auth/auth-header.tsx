import type { LucideIcon } from "lucide-react";
import * as React from "react";

export function AuthHeader({
  title,
  description,
  icon: Icon,
}: {
  title: string;
  description?: React.ReactNode;
  icon?: LucideIcon;
}) {
  return (
    <div className="flex flex-col gap-2">
      {Icon ? (
        <span className="mb-2 flex size-12 items-center justify-center rounded-full bg-primary/15">
          <Icon className="size-6 text-primary" aria-hidden />
        </span>
      ) : null}
      <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
      {description ? <p className="text-sm text-muted">{description}</p> : null}
    </div>
  );
}
