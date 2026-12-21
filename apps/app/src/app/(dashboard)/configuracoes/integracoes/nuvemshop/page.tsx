import type { Metadata } from "next";
import { Suspense } from "react";
import { NuvemshopReturn } from "@/components/integrations/nuvemshop-return";

// The address carries a one-time authorization code: never send it as a referrer.
export const metadata: Metadata = { title: "Conectando a Nuvemshop", referrer: "no-referrer" };

export default function Page() {
  return (
    <Suspense>
      <NuvemshopReturn />
    </Suspense>
  );
}
