"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  isActive,
  PRIMARY_NAV,
  PRODUCT_NAV,
  SETTINGS_NAV,
  type NavItem,
  type NavProductSection,
} from "@/components/layout/nav-items";
import { ProductIcon } from "@/components/product-icon";
import { Badge } from "@/components/ui/badge";
import { availabilityLabels } from "@/content/site/products";
import { useAuth } from "@/lib/auth/auth-provider";
import { classNames } from "@/lib/utils";

type NavigateHandler = (() => void) | undefined;

const linkClassName =
  "flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-muted transition-colors hover:bg-surface-raised hover:text-foreground";
const activeClassName = "bg-primary/10 text-foreground shadow-[inset_3px_0_0_var(--primary)]";

export function SidebarNav({ onNavigate }: { onNavigate?: () => void }) {
  return (
    <nav aria-label="Navegação principal" className="flex flex-col gap-5">
      <ul className="flex flex-col gap-1">
        {PRIMARY_NAV.map((item) => (
          <li key={item.href}>
            <NavEntry item={item} onNavigate={onNavigate} />
          </li>
        ))}
      </ul>

      <div className="flex flex-col gap-4">
        {PRODUCT_NAV.map((section) =>
          section.items.length > 0 ? (
            <ProductGroup key={section.href} section={section} onNavigate={onNavigate} />
          ) : (
            <ProductLink key={section.href} section={section} onNavigate={onNavigate} />
          ),
        )}
      </div>

      <ul className="flex flex-col gap-1 border-t border-border pt-4">
        <li>
          <NavEntry item={SETTINGS_NAV} onNavigate={onNavigate} />
        </li>
      </ul>
    </nav>
  );
}

/** Produto com telas: cabeçalho com nome e frase, e as telas dentro do grupo. */
function ProductGroup({
  section,
  onNavigate,
}: {
  section: NavProductSection;
  onNavigate: NavigateHandler;
}) {
  const { product } = section;
  const headingId = `nav-produto-${product.slug}`;
  return (
    <div role="group" aria-labelledby={headingId}>
      <p id={headingId} className="mb-1 flex items-baseline gap-2 px-3">
        <ProductIcon product={product.slug} className="size-3.5 self-center text-primary" />
        <span className="text-sm font-semibold text-foreground">{product.name}</span>
        <span className="text-xs text-muted">{product.tagline}</span>
      </p>
      <ul className="flex flex-col gap-1">
        {section.items.map((item) => (
          <li key={item.href}>
            <NavEntry item={item} onNavigate={onNavigate} />
          </li>
        ))}
      </ul>
    </div>
  );
}

/** Produto ainda sem telas: um link só, com a frase e o selo "Em breve". */
function ProductLink({
  section,
  onNavigate,
}: {
  section: NavProductSection;
  onNavigate: NavigateHandler;
}) {
  const pathname = usePathname() ?? "/";
  const { product } = section;
  const active = isActive(pathname, section.href);
  return (
    <Link
      href={section.href}
      onClick={onNavigate}
      aria-current={active ? "page" : undefined}
      className={classNames(linkClassName, "items-start", active && activeClassName)}
    >
      <ProductIcon
        product={product.slug}
        className={classNames("mt-0.5 size-4 shrink-0", active && "text-primary")}
      />
      <span className="flex min-w-0 flex-1 flex-col">
        <span className="flex items-center justify-between gap-2">
          <span className="font-semibold text-foreground">{product.name}</span>
          {product.availability === "coming-soon" ? (
            <Badge variant="muted" className="px-2 py-0 text-[0.6875rem]">
              {availabilityLabels[product.availability]}
            </Badge>
          ) : null}
        </span>
        <span className="text-xs font-normal">{product.tagline}</span>
      </span>
    </Link>
  );
}

function NavEntry({ item, onNavigate }: { item: NavItem; onNavigate: NavigateHandler }) {
  const pathname = usePathname() ?? "/";
  const { can } = useAuth();
  const active = isActive(pathname, item.href);
  const Icon = item.icon;
  const children = item.children?.filter((child) => !child.permission || can(child.permission));

  return (
    <>
      <Link
        href={children?.length ? (children[0]?.href ?? item.href) : item.href}
        onClick={onNavigate}
        aria-current={active && !children?.length ? "page" : undefined}
        className={classNames(
          linkClassName,
          active && "bg-primary/10 text-foreground",
          active && !children?.length && activeClassName,
        )}
      >
        <Icon className={classNames("size-4", active && "text-primary")} aria-hidden />
        {item.title}
      </Link>
      {children?.length && active ? (
        <ul className="mt-1 ml-5 flex flex-col gap-0.5 border-l border-border pl-3">
          {children.map((child) => {
            const childActive = isActive(pathname, child.href);
            return (
              <li key={child.href}>
                <Link
                  href={child.href}
                  onClick={onNavigate}
                  aria-current={childActive ? "page" : undefined}
                  className={classNames(
                    "block rounded-md px-3 py-1.5 text-sm text-muted transition-colors hover:text-foreground",
                    childActive && "font-medium text-primary",
                  )}
                >
                  {child.title}
                </Link>
              </li>
            );
          })}
        </ul>
      ) : null}
    </>
  );
}
