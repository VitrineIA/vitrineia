import { cva, type VariantProps } from "class-variance-authority";
import { AlertTriangle, CheckCircle2, Info, XCircle } from "lucide-react";
import * as React from "react";
import { classNames } from "@/lib/utils";

const alertVariants = cva("relative flex w-full gap-3 rounded-lg border p-4 text-sm", {
  variants: {
    variant: {
      info: "border-accent/40 bg-accent-soft text-foreground",
      success: "border-success/40 bg-success/10 text-foreground",
      warning: "border-warning/40 bg-warning/10 text-foreground",
      danger: "border-danger/50 bg-danger/10 text-foreground",
    },
  },
  defaultVariants: { variant: "info" },
});

const icons = {
  info: Info,
  success: CheckCircle2,
  warning: AlertTriangle,
  danger: XCircle,
} as const;

const iconColors = {
  info: "text-accent",
  success: "text-success",
  warning: "text-warning",
  danger: "text-danger-text",
} as const;

export interface AlertProperties
  extends React.HTMLAttributes<HTMLDivElement>, VariantProps<typeof alertVariants> {
  title?: string;
}

export function Alert({ className, variant, title, children, ...props }: AlertProperties) {
  const resolvedVariant = variant ?? "info";
  const Icon = icons[resolvedVariant];
  return (
    <div
      role={resolvedVariant === "danger" || resolvedVariant === "warning" ? "alert" : "status"}
      className={classNames(alertVariants({ variant: resolvedVariant }), className)}
      {...props}
    >
      <Icon
        className={classNames("mt-0.5 size-4 shrink-0", iconColors[resolvedVariant])}
        aria-hidden
      />
      <div className="flex flex-col gap-1">
        {title ? <p className="font-semibold">{title}</p> : null}
        {children ? <div className="text-muted [&_a]:text-primary">{children}</div> : null}
      </div>
    </div>
  );
}
