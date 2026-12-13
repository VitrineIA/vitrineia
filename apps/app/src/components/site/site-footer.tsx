import Link from "next/link";
import { BrandLogo } from "@/components/layout/brand";
import { footer } from "@/content/site/landing";
import { products } from "@/content/site/products";
import { links } from "@/lib/site-links";
import { Container } from "@/components/site/container";

const linkStyle = "text-sm text-muted transition-colors hover:text-foreground";

export function SiteFooter() {
  const currentYear = new Date().getFullYear();

  return (
    <footer className="border-t border-white/5 bg-surface-sunken/60">
      <Container className="grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr]">
        <div>
          <BrandLogo />
          <p className="mt-4 max-w-xs text-sm leading-relaxed text-muted">{footer.tagline}</p>
        </div>

        <FooterGroup title="Produtos">
          {products.map((product) => (
            <Link key={product.slug} href={`/#${product.slug}`} className={linkStyle}>
              {product.name}
            </Link>
          ))}
        </FooterGroup>

        <FooterGroup title="Conta">
          <Link href={links.login} className={linkStyle}>
            Entrar
          </Link>
          <Link href={links.register} className={linkStyle}>
            Criar conta
          </Link>
        </FooterGroup>

        <FooterGroup title="Legal">
          <Link href={links.terms} className={linkStyle}>
            Termos de uso
          </Link>
          <Link href={links.privacy} className={linkStyle}>
            Privacidade
          </Link>
          <a href={`mailto:${links.contactEmail}`} className={linkStyle}>
            {links.contactEmail}
          </a>
        </FooterGroup>
      </Container>

      <div className="border-t border-white/5 py-6 text-center text-xs text-muted">
        © {currentYear} VitrineIA. Todos os direitos reservados.
      </div>
    </footer>
  );
}

function FooterGroup({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <div>
      <h2 className="mb-4 text-xs font-bold tracking-widest text-muted uppercase">{title}</h2>
      <div className="flex flex-col gap-2">{children}</div>
    </div>
  );
}
