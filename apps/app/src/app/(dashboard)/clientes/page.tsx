import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Clientes" };

export default function Page() {
  return (
    <ComingSoon
      title="Clientes"
      description="Sua base de clientes, segmentada pelo histórico de compras."
    />
  );
}
