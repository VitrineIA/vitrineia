"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { NAV_ITEMS, isActive } from "@/components/layout/nav-items";
import { useAuth } from "@/lib/auth/auth-provider";
import { classNames } from "@/lib/utils";

export function SidebarNav({ onNavigate }: { onNavigate?: () => void }) {
  const pathname = usePathname() ?? "/";
  const { can } = useAuth();

  return (
    <nav aria-label="Navegação principal" className="flex flex-col gap-1">
      {NAV_ITEMS.map((item) => {
        const active = isActive(pathname, item.href);
        const Icon = item.icon;
        const children = item.children?.filter(
          (child) => !child.permission || can(child.permission),
        );
        return (
          <div key={item.href}>
            <Link
              href={children?.length ? (children[0]?.href ?? item.href) : item.href}
              onClick={onNavigate}
              aria-current={active && !children?.length ? "page" : undefined}
              className={classNames(
                "flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-muted transition-colors hover:bg-surface-raised hover:text-foreground",
                active && "bg-primary/10 text-foreground",
                active && !children?.length && "shadow-[inset_3px_0_0_var(--primary)]",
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
          </div>
        );
      })}
    </nav>
  );
}
