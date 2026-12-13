import { journey } from "@/content/site/landing";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";

export function HowItWorks() {
  return (
    <section id="como-funciona" aria-labelledby="como-funciona-titulo" className="py-24">
      <Container>
        <SectionHeading
          id="como-funciona-titulo"
          eyebrow="Como funciona"
          title="Da conexão da loja à"
          titleHighlight="primeira campanha"
          subtitle="Uma configuração conversacional, curta, e você no controle do começo ao fim."
        />

        <ol className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {journey.map((step, index) => (
            <li
              key={step.title}
              className="relative rounded-2xl border border-border bg-surface p-6"
            >
              <span
                aria-hidden
                className="inline-flex size-9 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-foreground"
              >
                {index + 1}
              </span>
              <h3 className="mt-4 text-lg font-bold">{step.title}</h3>
              <p className="mt-1 leading-relaxed text-muted">{step.description}</p>
            </li>
          ))}
        </ol>
      </Container>
    </section>
  );
}
