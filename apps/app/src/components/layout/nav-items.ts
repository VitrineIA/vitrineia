import {
  BarChart3,
  BrainCircuit,
  Crown,
  LayoutDashboard,
  Megaphone,
  Settings,
  Target,
  Users,
  type LucideIcon,
} from "lucide-react";
import type { Permission } from "@/lib/api/types";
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

export const NAV_ITEMS: NavItem[] = [
  { title: "Visão geral", href: DASHBOARD_HOME, icon: LayoutDashboard },
  { title: "Clientes", href: "/clientes", icon: Users },
  { title: "Oportunidades", href: "/oportunidades", icon: Target },
  { title: "Campanhas", href: "/campanhas", icon: Megaphone },
  { title: "Resultados", href: "/resultados", icon: BarChart3 },
  { title: "Intelligence", href: "/intelligence", icon: BrainCircuit },
  { title: "Club", href: "/club", icon: Crown },
  {
    title: "Configurações",
    href: "/configuracoes",
    icon: Settings,
    children: [
      { title: "Conta", href: "/configuracoes/conta" },
      { title: "Equipe", href: "/configuracoes/equipe" },
      {
        title: "Segurança e auditoria",
        href: "/configuracoes/seguranca",
        permission: "audit.view",
      },
    ],
  },
];

export function isActive(pathname: string, href: string): boolean {
  return pathname === href || pathname.startsWith(`${href}/`);
}
