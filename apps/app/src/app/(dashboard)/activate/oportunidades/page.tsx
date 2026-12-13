import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Oportunidades · Activate" };

export default function Page() {
  return (
    <ComingSoon
      product="activate"
      title="Oportunidades"
      description="Clientes com maior chance de recompra agora."
    />
  );
}
