import { classNames } from "@/lib/class-names";

type SectionHeadingProperties = {
  id?: string;
  eyebrow: string;
  title: string;
  titleHighlight?: string;
  subtitle?: string;
  align?: "center" | "start";
};

export function SectionHeading({
  id,
  eyebrow,
  title,
  titleHighlight,
  subtitle,
  align = "center",
}: SectionHeadingProperties) {
  return (
    <div className={classNames("mb-12 max-w-2xl", align === "center" && "mx-auto text-center")}>
      <p className="mb-4 inline-flex rounded-full border border-primary/25 bg-primary/10 px-4 py-1 text-xs font-semibold tracking-wide text-primary uppercase">
        {eyebrow}
      </p>
      <h2 id={id} className="text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">
        {title} {titleHighlight && <span className="text-gradient-brand">{titleHighlight}</span>}
      </h2>
      {subtitle && <p className="mt-4 text-lg leading-relaxed text-muted">{subtitle}</p>}
    </div>
  );
}
