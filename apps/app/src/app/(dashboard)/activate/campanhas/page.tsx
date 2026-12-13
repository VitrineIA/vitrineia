import type { Metadata } from "next";
import { ComingSoon } from "@/components/coming-soon";

export const metadata: Metadata = { title: "Campanhas · Activate" };

export default function Page() {
  return (
    <ComingSoon
      product="activate"
      title="Campanhas"
      description="Campanhas autorizadas por você, enviadas pelo WhatsApp."
    />
  );
}
