import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Resultados" };

export default function Page() {
  return <ComingSoon title="Resultados" description="Acompanhe o que suas campanhas geraram." />;
}
