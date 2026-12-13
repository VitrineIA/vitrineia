import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Conta" };

export default function Page() {
  return <ComingSoon title="Conta" description="Seus dados de acesso." />;
}
