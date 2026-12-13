import type { Metadata } from "next";
import { Control } from "@/components/site/sections/control";
import { Example } from "@/components/site/sections/example";
import { FinalCallToAction } from "@/components/site/sections/final-call-to-action";
import { FrequentlyAskedQuestions } from "@/components/site/sections/frequently-asked-questions";
import { Hero } from "@/components/site/sections/hero";
import { HowItWorks } from "@/components/site/sections/how-it-works";
import { Pricing } from "@/components/site/sections/pricing";
import { Problem } from "@/components/site/sections/problem";
import { Products } from "@/components/site/sections/products";

const description =
  "Inteligência comercial para e-commerce: descubra oportunidades na sua base, crie campanhas pelo WhatsApp e transforme relacionamento em novas vendas.";

export const metadata: Metadata = {
  title: { absolute: "VitrineIA · Venda mais para quem já conhece você" },
  description,
  alternates: { canonical: "/" },
  openGraph: {
    type: "website",
    locale: "pt_BR",
    siteName: "VitrineIA",
    title: "VitrineIA · Venda mais para quem já conhece você",
    description,
    images: [{ url: "/android-chrome-512x512.png", width: 512, height: 512, alt: "VitrineIA" }],
  },
};

export default function HomePage() {
  return (
    <>
      <Hero />
      <Problem />
      <Products />
      <Example />
      <HowItWorks />
      <Control />
      <Pricing />
      <FrequentlyAskedQuestions />
      <FinalCallToAction />
    </>
  );
}
