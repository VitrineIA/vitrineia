import { Control } from "@/components/sections/control";
import { Example } from "@/components/sections/example";
import { FinalCallToAction } from "@/components/sections/final-call-to-action";
import { FrequentlyAskedQuestions } from "@/components/sections/frequently-asked-questions";
import { Hero } from "@/components/sections/hero";
import { HowItWorks } from "@/components/sections/how-it-works";
import { Pricing } from "@/components/sections/pricing";
import { Problem } from "@/components/sections/problem";
import { Products } from "@/components/sections/products";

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
