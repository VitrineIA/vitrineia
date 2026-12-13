import type { Metadata } from "next";
import { LegalPage } from "@/components/site/legal-page";
import { privacyPolicy } from "@/content/site/legal";

export const metadata: Metadata = {
  title: privacyPolicy.title,
  description: privacyPolicy.description,
  alternates: { canonical: "/privacidade" },
};

export default function PrivacyPage() {
  return <LegalPage document={privacyPolicy} />;
}
