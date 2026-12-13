import { ArrowRight } from "lucide-react";
import { finalCallToAction } from "@/content/site/landing";
import { links } from "@/lib/site-links";
import Link from "next/link";
import { Button } from "@/components/ui/button";
import { Container } from "@/components/site/container";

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
        <Button asChild size="lg" className="mt-8 h-12">
          <Link href={links.register}>
            {finalCallToAction.button}
            <ArrowRight aria-hidden />
          </Link>
        </Button>
      </Container>
    </section>
  );
}
