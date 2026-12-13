import { ChevronDown } from "lucide-react";
import { frequentlyAskedQuestions } from "@/content/site/landing";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";

/** <details> nativo: abre e fecha com teclado e leitor de tela sem JavaScript. */
export function FrequentlyAskedQuestions() {
  return (
    <section
      id="duvidas"
      aria-labelledby="duvidas-titulo"
      className="border-t border-white/5 py-24"
    >
      <Container className="max-w-3xl">
        <SectionHeading
          id="duvidas-titulo"
          eyebrow="Dúvidas"
          title="Perguntas"
          titleHighlight="frequentes"
        />

        <div className="space-y-3">
          {frequentlyAskedQuestions.map((entry) => (
            <details
              key={entry.question}
              className="group rounded-xl border border-border bg-surface"
            >
              <summary className="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-4 font-semibold [&::-webkit-details-marker]:hidden">
                {entry.question}
                <ChevronDown
                  aria-hidden
                  className="size-5 shrink-0 text-muted transition-transform group-open:rotate-180"
                />
              </summary>
              <p className="px-6 pb-5 leading-relaxed text-muted">{entry.answer}</p>
            </details>
          ))}
        </div>
      </Container>
    </section>
  );
}
