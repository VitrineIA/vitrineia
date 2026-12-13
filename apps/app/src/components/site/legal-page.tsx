import type { LegalDocument } from "@/content/site/legal";
import { Container } from "@/components/site/container";

export function LegalPage({ document }: { document: LegalDocument }) {
  return (
    <article className="pt-32 pb-24">
      <Container className="max-w-3xl">
        <h1 className="text-4xl font-extrabold tracking-tight">{document.title}</h1>
        <p className="mt-2 text-sm text-muted">Última atualização: {document.lastUpdated}</p>
        <p className="mt-8 text-lg leading-relaxed text-muted">{document.introduction}</p>

        {document.sections.map((section) => (
          <section key={section.title} className="mt-10">
            <h2 className="text-xl font-bold">{section.title}</h2>
            {section.paragraphs?.map((paragraph) => (
              <p key={paragraph} className="mt-3 leading-relaxed text-muted">
                {paragraph}
              </p>
            ))}
            {section.items && (
              <ul className="mt-3 list-disc space-y-2 pl-6 leading-relaxed text-muted marker:text-primary">
                {section.items.map((item) => (
                  <li key={item}>{item}</li>
                ))}
              </ul>
            )}
            {section.closing?.map((paragraph) => (
              <p key={paragraph} className="mt-3 leading-relaxed text-muted">
                {paragraph}
              </p>
            ))}
          </section>
        ))}
      </Container>
    </article>
  );
}
