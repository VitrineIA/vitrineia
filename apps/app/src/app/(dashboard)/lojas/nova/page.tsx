import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Criar loja" };

export default function Page() {
  return <ComingSoon title="Criar loja" description="Cadastre sua loja para começar." />;
}
