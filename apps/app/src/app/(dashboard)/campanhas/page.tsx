import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Campanhas" };

export default function Page() {
  return (
    <ComingSoon
      title="Campanhas"
      description="Campanhas autorizadas por você, enviadas pelo WhatsApp."
    />
  );
}
