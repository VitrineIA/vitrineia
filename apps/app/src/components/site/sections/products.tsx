import { Check } from "lucide-react";
import { availabilityLabels, products } from "@/content/site/products";
import { classNames } from "@/lib/utils";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";
import { ProductIcon } from "@/components/product-icon";

export function Products() {
  return (
    <section id="produtos" aria-labelledby="produtos-titulo" className="py-24">
      <Container>
        <SectionHeading
          id="produtos-titulo"
          eyebrow="Produtos"
          title="Três produtos,"
          titleHighlight="uma base de clientes"
          subtitle="Compartilham os dados da sua loja, mas podem ser contratados separadamente. Começamos pelo Activate."
        />

        <div className="grid gap-6 lg:grid-cols-3">
          {products.map((product) => {
            const isAvailableFirst = product.availability === "first-launch";

            return (
              <article
                key={product.slug}
                id={product.slug}
                aria-labelledby={`${product.slug}-titulo`}
                className={classNames(
                  "flex flex-col rounded-2xl border bg-surface p-8 transition-colors",
                  isAvailableFirst
                    ? "border-primary/60 shadow-[0_0_48px_rgb(245_158_11_/_0.08)]"
                    : "border-border hover:border-muted/40",
                )}
              >
                <div className="flex items-center justify-between gap-4">
                  <span className="inline-flex size-12 items-center justify-center rounded-xl bg-primary/10">
                    <ProductIcon product={product.slug} className="size-6 text-primary" />
                  </span>
                  <span
                    className={classNames(
                      "rounded-full px-3 py-1 text-xs font-semibold",
                      isAvailableFirst
                        ? "bg-primary text-primary-foreground"
                        : "bg-accent-soft text-foreground",
                    )}
                  >
                    {availabilityLabels[product.availability]}
                  </span>
                </div>

                <p className="mt-6 text-sm font-semibold tracking-wide text-primary uppercase">
                  {product.tagline}
                </p>
                <h3 id={`${product.slug}-titulo`} className="mt-1 text-2xl font-bold">
                  {product.name}
                </h3>
                <p className="mt-2 text-sm text-muted italic">“{product.question}”</p>
                <p className="mt-4 leading-relaxed text-muted">{product.description}</p>

                <ul className="mt-6 space-y-3 border-t border-border pt-6">
                  {product.capabilities.map((capability) => (
                    <li key={capability} className="flex gap-3 text-sm">
                      <Check aria-hidden className="mt-0.5 size-4 shrink-0 text-success" />
                      <span>{capability}</span>
                    </li>
                  ))}
                </ul>
              </article>
            );
          })}
        </div>
      </Container>
    </section>
  );
}
