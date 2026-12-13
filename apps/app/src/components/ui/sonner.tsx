"use client";

import { Toaster as Sonner, type ToasterProps } from "sonner";

export { toast } from "sonner";

export function Toaster(props: ToasterProps) {
  return (
    <Sonner
      theme="dark"
      position="top-right"
      richColors
      closeButton
      toastOptions={{
        classNames: {
          toast: "!bg-surface-raised !border-border !text-foreground",
          description: "!text-muted",
        },
      }}
      {...props}
    />
  );
}
