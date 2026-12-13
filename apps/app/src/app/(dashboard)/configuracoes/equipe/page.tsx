import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Equipe" };

export default function Page() {
  return <ComingSoon title="Equipe" description="Quem tem acesso à loja." />;
}
