"use client";

import Link from "next/link";
import { Menu, X } from "lucide-react";
import { useEffect, useState } from "react";
import { BrandLogo } from "@/components/layout/brand";
import { Button } from "@/components/ui/button";
import { navigation } from "@/content/site/landing";
import { useAuth } from "@/lib/auth/auth-provider";
import { links } from "@/lib/site-links";
import { Container } from "./container";

/** Âncoras absolutas ("/#produtos") para o menu funcionar também nas páginas legais. */
function anchorFromHome(href: string) {
  return `/${href}`;
}

/** Quem já está logado vê o atalho para o painel; os outros, entrar e criar conta. */
function AccountActions({
  stacked = false,
  onNavigate,
}: {
  stacked?: boolean;
  onNavigate?: () => void;
}) {
  const { status } = useAuth();

  if (status === "authenticated") {
    return (
      <Button asChild className={stacked ? "w-full" : undefined}>
        <Link href={links.dashboard} onClick={onNavigate}>
          Ir para o painel
        </Link>
      </Button>
    );
  }

  return (
    <>
      <Button
        asChild
        variant={stacked ? "outline" : "ghost"}
        className={stacked ? "w-full" : undefined}
      >
        <Link href={links.login} onClick={onNavigate}>
          Entrar
        </Link>
      </Button>
      <Button asChild className={stacked ? "w-full" : undefined}>
        <Link href={links.register} onClick={onNavigate}>
          Criar conta
        </Link>
      </Button>
    </>
  );
}

export function SiteHeader() {
  const [isMenuOpen, setIsMenuOpen] = useState(false);

  useEffect(() => {
    if (!isMenuOpen) return;

    function closeOnEscape(event: KeyboardEvent) {
      if (event.key === "Escape") setIsMenuOpen(false);
    }

    window.addEventListener("keydown", closeOnEscape);
    return () => window.removeEventListener("keydown", closeOnEscape);
  }, [isMenuOpen]);

  const closeMenu = () => setIsMenuOpen(false);

  return (
    <header className="fixed inset-x-0 top-0 z-50 border-b border-white/5 bg-background/85 backdrop-blur-xl">
      <Container className="flex h-16 items-center justify-between gap-6">
        <BrandLogo />

        <nav aria-label="Principal" className="hidden md:block">
          <ul className="flex items-center gap-7">
            {navigation.map((item) => (
              <li key={item.href}>
                <Link
                  href={anchorFromHome(item.href)}
                  className="text-sm font-medium text-muted transition-colors hover:text-foreground"
                >
                  {item.label}
                </Link>
              </li>
            ))}
          </ul>
        </nav>

        <div className="hidden items-center gap-2 md:flex">
          <AccountActions />
        </div>

        <button
          type="button"
          className="inline-flex size-10 items-center justify-center rounded-lg text-foreground hover:bg-surface-raised md:hidden"
          aria-expanded={isMenuOpen}
          aria-controls="mobile-menu"
          aria-label={isMenuOpen ? "Fechar menu" : "Abrir menu"}
          onClick={() => setIsMenuOpen((isOpen) => !isOpen)}
        >
          {isMenuOpen ? (
            <X aria-hidden className="size-5" />
          ) : (
            <Menu aria-hidden className="size-5" />
          )}
        </button>
      </Container>

      {isMenuOpen && (
        <nav id="mobile-menu" aria-label="Menu" className="border-t border-white/5 md:hidden">
          <Container className="py-4">
            <ul className="flex flex-col">
              {navigation.map((item) => (
                <li key={item.href}>
                  <Link
                    href={anchorFromHome(item.href)}
                    onClick={closeMenu}
                    className="block py-3 text-base text-muted hover:text-foreground"
                  >
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
            <div className="mt-4 flex flex-col gap-2 border-t border-white/5 pt-4">
              <AccountActions stacked onNavigate={closeMenu} />
            </div>
          </Container>
        </nav>
      )}
    </header>
  );
}
