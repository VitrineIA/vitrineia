import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Club" };

export default function Page() {
  return <ComingSoon title="Club" description="O clube de relacionamento da sua loja." />;
}
