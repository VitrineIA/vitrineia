import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Resultados · Activate" };

export default function Page() {
  return (
    <ComingSoon
      product="activate"
      title="Resultados"
      description="Receita atribuída às suas campanhas, com entregas, respostas e custos."
    />
  );
}
