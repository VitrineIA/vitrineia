import { BarChart3, Crown, Target } from "lucide-react";
import { BrandLogo, BrandMark } from "@/components/layout/brand";

const HIGHLIGHTS = [
  { icon: Target, title: "Activate", text: "Encontre oportunidades de recompra na sua base." },
  { icon: BarChart3, title: "Intelligence", text: "Entenda o desempenho da loja com evidências." },
  { icon: Crown, title: "Club", text: "Relacionamento com quem já compra de você." },
];

/** Painel de marca do layout público (metade esquerda em telas grandes). */
export function AuthBrandPanel() {
  return (
    <aside className="relative hidden overflow-hidden border-r border-border bg-brand-gradient lg:flex lg:flex-col lg:justify-between lg:p-12">
      <div
        aria-hidden
        className="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-primary/20 blur-3xl"
      />
      <div
        aria-hidden
        className="pointer-events-none absolute -bottom-32 -left-16 size-96 rounded-full bg-accent/25 blur-3xl"
      />
      <BrandLogo className="relative" />
      <div className="relative flex flex-col gap-6">
        <BrandMark size={56} />
        <h2 className="max-w-md text-4xl leading-tight font-bold tracking-tight">
          Venda mais para quem <span className="text-primary">já conhece você.</span>
        </h2>
        <p className="max-w-md text-muted">
          Inteligência, relacionamento e execução para transformar a base de clientes do seu
          e-commerce em novas vendas.
        </p>
        <ul className="flex flex-col gap-4">
          {HIGHLIGHTS.map(({ icon: Icon, title, text }) => (
            <li key={title} className="flex items-start gap-3">
              <span className="flex size-9 shrink-0 items-center justify-center rounded-lg border border-border bg-surface/70">
                <Icon className="size-4 text-primary" aria-hidden />
              </span>
              <span className="text-sm">
                <span className="font-semibold">{title}.</span>{" "}
                <span className="text-muted">{text}</span>
              </span>
            </li>
          ))}
        </ul>
      </div>
      <p className="relative text-xs text-muted">© VitrineIA</p>
    </aside>
  );
}
