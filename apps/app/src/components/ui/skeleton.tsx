import * as React from "react";
import { classNames } from "@/lib/utils";

export function Skeleton({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      aria-hidden
      className={classNames("animate-pulse rounded-md bg-surface-raised", className)}
      {...props}
    />
  );
}
