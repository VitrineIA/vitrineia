import { problem } from "@/content/site/landing";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";

export function Problem() {
  return (
    <section
      aria-labelledby="problema-titulo"
      className="border-y border-white/5 bg-surface/50 py-20"
    >
      <Container className="grid items-center gap-12 lg:grid-cols-2">
        <div>
          <SectionHeading
            id="problema-titulo"
            eyebrow={problem.eyebrow}
            title={problem.title}
            titleHighlight={problem.titleHighlight}
            align="start"
          />
          {problem.paragraphs.map((paragraph) => (
            <p key={paragraph} className="mt-4 text-lg leading-relaxed text-muted first:mt-0">
              {paragraph}
            </p>
          ))}
        </div>

        <ul className="grid gap-4">
          {problem.points.map((point) => (
            <li key={point.title} className="rounded-xl border border-border bg-surface-raised p-6">
              <h3 className="font-bold">{point.title}</h3>
              <p className="mt-1 text-muted">{point.description}</p>
            </li>
          ))}
        </ul>
      </Container>
    </section>
  );
}
