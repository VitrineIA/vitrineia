import Link from "next/link";
import type { ComponentProps } from "react";
import { classNames } from "@/lib/class-names";

const variants = {
  primary:
    "bg-primary text-primary-foreground shadow-[0_0_32px_rgb(245_158_11_/_0.25)] hover:bg-primary-hover",
  secondary: "border border-border text-foreground hover:border-muted hover:bg-surface-raised",
  ghost: "text-muted hover:text-foreground",
} as const;

const sizes = {
  medium: "h-10 px-4 text-sm",
  large: "h-12 px-6 text-base",
} as const;

type ButtonLinkProperties = ComponentProps<typeof Link> & {
  variant?: keyof typeof variants;
  size?: keyof typeof sizes;
};

/** Link com cara de botão. Toda ação do site é navegação (âncora ou painel), então não há <button> aqui. */
export function ButtonLink({
  variant = "primary",
  size = "medium",
  className,
  ...properties
}: ButtonLinkProperties) {
  return (
    <Link
      className={classNames(
        "inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors",
        variants[variant],
        sizes[size],
        className,
      )}
      {...properties}
    />
  );
}
