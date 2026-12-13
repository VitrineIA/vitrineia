"use client";

import { Label as LabelPrimitive } from "radix-ui";
import * as React from "react";
import { classNames } from "@/lib/utils";

export function Label({ className, ...props }: React.ComponentProps<typeof LabelPrimitive.Root>) {
  return (
    <LabelPrimitive.Root
      className={classNames("text-sm leading-none font-medium text-foreground", className)}
      {...props}
    />
  );
}
