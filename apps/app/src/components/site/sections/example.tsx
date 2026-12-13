import { exampleStore, products } from "@/content/site/products";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";
import { ProductIcon } from "@/components/product-icon";

const productNames = Object.fromEntries(products.map((product) => [product.slug, product.name]));

export function Example() {
  return (
    <section
      aria-labelledby="exemplo-titulo"
      className="border-y border-white/5 bg-surface/50 py-24"
    >
      <Container>
        <SectionHeading
          id="exemplo-titulo"
          eyebrow="Na prática"
          title="Um exemplo,"
          titleHighlight="três produtos"
          subtitle={`Imagine a ${exampleStore.name}, uma loja com clientes que já compraram e uma operação de WhatsApp.`}
        />

        <ol className="grid gap-6 md:grid-cols-3">
          {exampleStore.situations.map((entry) => (
            <li
              key={entry.product}
              className="rounded-2xl border border-border bg-surface-raised p-6"
            >
              <p className="inline-flex items-center gap-2 text-sm font-semibold text-primary">
                <ProductIcon product={entry.product} className="size-4" />
                {productNames[entry.product]}
              </p>
              <p className="mt-4 text-lg font-bold">{entry.situation}</p>
              <p className="mt-2 leading-relaxed text-muted">{entry.outcome}</p>
            </li>
          ))}
        </ol>

        <p className="mt-8 text-center text-sm text-muted">
          Loja fictícia. Os números são ilustrativos, não resultados obtidos nem projeções
          garantidas.
        </p>
      </Container>
    </section>
  );
}
