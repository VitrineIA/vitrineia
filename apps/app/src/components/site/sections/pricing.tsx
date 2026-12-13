import { formatMonthlyPrice, pricing, pricingDisclaimer } from "@/content/site/pricing";
import { links } from "@/lib/site-links";
import { classNames } from "@/lib/utils";
import Link from "next/link";
import { Button } from "@/components/ui/button";
import { Container } from "@/components/site/container";
import { SectionHeading } from "@/components/site/section-heading";

export function Pricing() {
  return (
    <section id="planos" aria-labelledby="planos-titulo" className="py-24">
      <Container>
        <SectionHeading
          id="planos-titulo"
          eyebrow="Planos"
          title="Preços acessíveis,"
          titleHighlight="pague pelo que usar"
          subtitle="Cada produto é contratado separadamente. As faixas mudam a franquia, não as funcionalidades."
        />

        <div className="grid items-start gap-6 lg:grid-cols-3">
          {pricing.map((plan) => (
            <article
              key={plan.product}
              aria-labelledby={`plano-${plan.product}`}
              className={classNames(
                "flex h-full flex-col rounded-2xl border bg-surface p-8",
                plan.highlighted
                  ? "border-primary bg-linear-to-b from-primary/10 to-surface shadow-[0_0_48px_rgb(245_158_11_/_0.1)]"
                  : "border-border",
              )}
            >
              <h3 id={`plano-${plan.product}`} className="text-xl font-bold">
                {plan.product}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-muted">{plan.summary}</p>

              {plan.tiers.length > 0 ? (
                <ul className="mt-6 space-y-3">
                  {plan.tiers.map((tier) => (
                    <li
                      key={tier.name}
                      className="flex items-baseline justify-between gap-4 rounded-xl border border-border bg-surface-raised px-4 py-3"
                    >
                      <span>
                        <span className="block font-semibold">{tier.name}</span>
                        <span className="text-xs text-muted">{tier.allowance}</span>
                      </span>
                      <span className="text-right whitespace-nowrap">
                        <span className="text-2xl font-extrabold">
                          {formatMonthlyPrice(tier.monthlyPrice)}
                        </span>
                        <span className="text-sm text-muted">/mês</span>
                      </span>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="mt-6 rounded-xl border border-dashed border-border px-4 py-6 text-center text-2xl font-extrabold">
                  {plan.pendingPriceLabel}
                </p>
              )}

              <p className="mt-6 grow text-sm text-muted">{plan.note}</p>

              {plan.highlighted && (
                <Button asChild className="mt-6 w-full">
                  <Link href={links.register}>Conecte sua loja</Link>
                </Button>
              )}
            </article>
          ))}
        </div>

        <p className="mx-auto mt-8 max-w-3xl text-center text-sm text-muted">{pricingDisclaimer}</p>
      </Container>
    </section>
  );
}
