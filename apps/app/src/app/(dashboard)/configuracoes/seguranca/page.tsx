import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Segurança e auditoria" };

export default function Page() {
  return <ComingSoon title="Segurança e auditoria" description="Eventos de segurança da loja." />;
}
