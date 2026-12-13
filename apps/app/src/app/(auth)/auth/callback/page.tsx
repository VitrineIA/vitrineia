import type { Metadata } from "next";
import { Suspense } from "react";
import { GoogleCallback } from "@/components/auth/google-callback";

export const metadata: Metadata = { title: "Entrando" };

export default function Page() {
  return (
    <Suspense>
      <GoogleCallback />
    </Suspense>
  );
}
