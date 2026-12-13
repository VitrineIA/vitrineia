function withoutTrailingSlash(url: string) {
  return url.replace(/\/+$/, "");
}

/** Painel do lojista (apps/app). Em produção: https://app.vitrineia.app. */
export const appUrl = withoutTrailingSlash(
  process.env.NEXT_PUBLIC_APP_URL ?? "http://localhost:3000",
);

/** Endereço público deste site, usado em sitemap, robots e Open Graph. */
export const siteUrl = withoutTrailingSlash(
  process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3002",
);

export const links = {
  register: `${appUrl}/cadastro`,
  login: `${appUrl}/login`,
  terms: "/termos",
  privacy: "/privacidade",
  contactEmail: "contato@vitrineia.app",
} as const;
