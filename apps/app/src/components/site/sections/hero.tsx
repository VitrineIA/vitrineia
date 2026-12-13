import { ArrowRight, Check } from "lucide-react";
import { hero } from "@/content/site/landing";
import { links } from "@/lib/site-links";
import Link from "next/link";
import { Button } from "@/components/ui/button";
import { Container } from "@/components/site/container";

export function Hero() {
  return (
    <section className="relative overflow-hidden pt-36 pb-24 sm:pt-44 sm:pb-32">
      <div aria-hidden className="absolute inset-0 bg-glow" />
      <div aria-hidden className="absolute inset-0 bg-grid" />

      <Container className="relative text-center">
        <p className="mb-6 inline-flex rounded-full border border-primary/25 bg-primary/10 px-4 py-1.5 text-sm font-medium text-primary">
          {hero.badge}
        </p>

        <h1 className="mx-auto max-w-4xl text-4xl leading-[1.1] font-extrabold tracking-tight text-balance sm:text-6xl">
          {hero.title} <span className="text-gradient-brand">{hero.titleHighlight}</span>
        </h1>

        <p className="mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-muted sm:text-xl">
          {hero.subtitle}
        </p>

        <div className="mt-10 flex flex-wrap justify-center gap-4">
          <Button asChild size="lg" className="h-12 shadow-[0_0_32px_rgb(245_158_11_/_0.25)]">
            <Link href={links.register}>
              {hero.primaryCallToAction}
              <ArrowRight aria-hidden />
            </Link>
          </Button>
          <Button asChild size="lg" variant="outline" className="h-12">
            <Link href="#produtos">{hero.secondaryCallToAction}</Link>
          </Button>
        </div>

        <ul className="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-muted">
          {hero.notes.map((note) => (
            <li key={note} className="inline-flex items-center gap-1.5">
              <Check aria-hidden className="size-4 text-success" />
              {note}
            </li>
          ))}
        </ul>
      </Container>
    </section>
  );
}
