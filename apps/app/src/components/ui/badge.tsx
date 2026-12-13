import { cva, type VariantProps } from "class-variance-authority";
import * as React from "react";
import { classNames } from "@/lib/utils";

const badgeVariants = cva(
  "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap",
  {
    variants: {
      variant: {
        default: "border-border bg-surface-raised text-foreground",
        primary: "border-primary/40 bg-primary/15 text-primary",
        accent: "border-accent/40 bg-accent-soft text-foreground",
        success: "border-success/40 bg-success/15 text-success",
        danger: "border-danger/40 bg-danger/15 text-danger-text",
        warning: "border-warning/40 bg-warning/15 text-warning",
        muted: "border-border bg-transparent text-muted",
      },
    },
    defaultVariants: { variant: "default" },
  },
);

export interface BadgeProperties
  extends React.HTMLAttributes<HTMLSpanElement>, VariantProps<typeof badgeVariants> {}

export function Badge({ className, variant, ...props }: BadgeProperties) {
  return <span className={classNames(badgeVariants({ variant }), className)} {...props} />;
}
