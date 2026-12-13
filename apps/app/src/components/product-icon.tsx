import { Brain, Heart, Target, type LucideIcon } from "lucide-react";
import type { ProductSlug } from "@/content/site/products";

const icons: Record<ProductSlug, LucideIcon> = {
  activate: Target,
  intelligence: Brain,
  club: Heart,
};

export function ProductIcon({ product, className }: { product: ProductSlug; className?: string }) {
  const Icon = icons[product];
  return <Icon aria-hidden className={className} />;
}
