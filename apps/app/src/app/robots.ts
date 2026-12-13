import type { MetadataRoute } from "next";
import { siteUrl } from "@/lib/site-links";

export default function robots(): MetadataRoute.Robots {
  return {
    rules: {
      userAgent: "*",
      allow: ["/", "/termos", "/privacidade"],
      // Telas do painel e de autenticação não têm conteúdo público para indexar.
      disallow: [
        "/painel",
        "/clientes",
        "/activate",
        "/intelligence",
        "/club",
        "/configuracoes",
        "/lojas",
        "/auth",
        "/convite",
        "/redefinir-senha",
        "/verificar-email",
      ],
    },
    sitemap: `${siteUrl}/sitemap.xml`,
  };
}
