import {
  BarChart3,
  LayoutDashboard,
  Lightbulb,
  Megaphone,
  Settings,
  Users,
  type LucideIcon,
} from "lucide-react";
import type { Permission } from "@/lib/api/types";
import { findProduct, type Product } from "@/content/site/products";
import { DASHBOARD_HOME } from "@/lib/routes";

export interface NavChild {
  title: string;
  href: string;
  /** Esconde o item se o usuário não tiver a permissão na loja ativa. */
  permission?: Permission;
}

export interface NavItem {
  title: string;
  href: string;
  icon: LucideIcon;
  children?: NavChild[];
}

/**
 * Um produto no menu. Nome, frase e disponibilidade vêm da mesma fonte do site
 * (`content/site/products.ts`), para o lojista reconhecer no painel o que viu na landing.
 * Produto sem telas (`items` vazio) aparece como um link só, com o selo de disponibilidade.
 */
export interface NavProductSection {
  product: Product;
  href: string;
  items: NavItem[];
}

/** Fora dos produtos: a visão geral e a base de clientes, que alimenta os três. */
export const PRIMARY_NAV: NavItem[] = [
  { title: "Visão geral", href: DASHBOARD_HOME, icon: LayoutDashboard },
  { title: "Clientes", href: "/clientes", icon: Users },
];

export const PRODUCT_NAV: NavProductSection[] = [
  {
    product: findProduct("activate"),
    href: "/activate",
    items: [
      { title: "Oportunidades", href: "/activate/oportunidades", icon: Lightbulb },
      { title: "Campanhas", href: "/activate/campanhas", icon: Megaphone },
      { title: "Resultados", href: "/activate/resultados", icon: BarChart3 },
    ],
  },
  { product: findProduct("intelligence"), href: "/intelligence", items: [] },
  { product: findProduct("club"), href: "/club", items: [] },
];

export const SETTINGS_NAV: NavItem = {
  title: "Configurações",
  href: "/configuracoes",
  icon: Settings,
  children: [
    { title: "Conta", href: "/configuracoes/conta" },
    { title: "Equipe", href: "/configuracoes/equipe" },
    { title: "Integrações", href: "/configuracoes/integracoes" },
    {
      title: "Segurança e auditoria",
      href: "/configuracoes/seguranca",
      permission: "audit.view",
    },
  ],
};

export function isActive(pathname: string, href: string): boolean {
  return pathname === href || pathname.startsWith(`${href}/`);
}
