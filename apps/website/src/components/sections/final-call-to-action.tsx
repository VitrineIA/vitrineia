import { ArrowRight } from "lucide-react";
import { finalCallToAction } from "@/content/landing";
import { links } from "@/lib/links";
import { ButtonLink } from "@/components/ui/button-link";
import { Container } from "@/components/ui/container";

export function FinalCallToAction() {
  return (
    <section aria-labelledby="cta-titulo" className="relative overflow-hidden py-24">
      <div aria-hidden className="absolute inset-0 bg-brand-gradient opacity-70" />
      <Container className="relative text-center">
        <h2
          id="cta-titulo"
          className="text-3xl font-extrabold tracking-tight text-balance sm:text-4xl"
        >
          {finalCallToAction.title}
        </h2>
        <p className="mx-auto mt-4 max-w-xl text-lg text-muted">{finalCallToAction.subtitle}</p>
        <ButtonLink href={links.register} size="large" className="mt-8">
          {finalCallToAction.button}
          <ArrowRight aria-hidden className="size-5" />
        </ButtonLink>
      </Container>
    </section>
  );
}
