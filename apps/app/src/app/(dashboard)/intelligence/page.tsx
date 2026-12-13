import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Intelligence" };

export default function Page() {
  return (
    <ComingSoon
      title="Intelligence"
      description="Entenda o desempenho da loja e receba recomendações com evidências."
    />
  );
}
