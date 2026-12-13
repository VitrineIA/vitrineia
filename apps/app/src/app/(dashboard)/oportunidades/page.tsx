import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Oportunidades" };

export default function Page() {
  return (
    <ComingSoon title="Oportunidades" description="Clientes com maior chance de recompra agora." />
  );
}
