import { DASHBOARD_HOME } from "@/lib/routes";

/** Endereço público do site, usado em sitemap, robots e Open Graph. Em produção: https://vitrineia.app. */
export const siteUrl = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(
  /\/+$/,
  "",
);

/** Links do site (landing, termos, privacidade). O painel está no mesmo app. */
export const links = {
  register: "/cadastro",
  login: "/login",
  dashboard: DASHBOARD_HOME,
  terms: "/termos",
  privacy: "/privacidade",
  contactEmail: "contato@vitrineia.app",
} as const;
