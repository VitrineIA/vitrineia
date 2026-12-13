import { ShieldCheck } from "lucide-react";
import { control } from "@/content/site/landing";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";

export function Control() {
  return (
    <section
      id="seguranca"
      aria-labelledby="seguranca-titulo"
      className="border-y border-white/5 bg-surface/50 py-24"
    >
      <Container>
        <SectionHeading
          id="seguranca-titulo"
          eyebrow={control.eyebrow}
          title={control.title}
          titleHighlight={control.titleHighlight}
          subtitle={control.subtitle}
        />

        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {control.guardrails.map((guardrail) => (
            <li
              key={guardrail.title}
              className="flex gap-4 rounded-2xl border border-border bg-surface-raised p-6"
            >
              <ShieldCheck aria-hidden className="size-6 shrink-0 text-success" />
              <div>
                <h3 className="font-bold">{guardrail.title}</h3>
                <p className="mt-1 text-sm leading-relaxed text-muted">{guardrail.description}</p>
              </div>
            </li>
          ))}
        </ul>

        <div className="mx-auto mt-12 grid max-w-3xl gap-4 sm:grid-cols-2">
          {control.modes.map((mode) => (
            <div key={mode.name} className="rounded-2xl border border-accent/40 bg-accent-soft p-6">
              <h3 className="font-bold">Modo {mode.name.toLowerCase()}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted">{mode.description}</p>
            </div>
          ))}
        </div>
      </Container>
    </section>
  );
}
