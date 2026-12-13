import type { Metadata } from "next";
import { LegalPage } from "@/components/site/legal-page";
import { termsOfUse } from "@/content/site/legal";

export const metadata: Metadata = {
  title: termsOfUse.title,
  description: termsOfUse.description,
  alternates: { canonical: "/termos" },
};

export default function TermsPage() {
  return <LegalPage document={termsOfUse} />;
}
