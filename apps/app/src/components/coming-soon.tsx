import { Sparkles } from "lucide-react";
import { EmptyState } from "@/components/empty-state";
import { PageHeader } from "@/components/page-header";
import { ProductIcon } from "@/components/product-icon";
import { findProduct, type ProductSlug } from "@/content/site/products";

/** Placeholder das telas de produto que ainda não têm spec implementada. */
export function ComingSoon({
  title,
  description,
  product,
}: {
  title: string;
  description: string;
  /** Produto a que a tela pertence; aparece acima do título. */
  product?: ProductSlug;
}) {
  return (
    <>
      <PageHeader
        title={title}
        description={description}
        eyebrow={
          product ? (
            <>
              <ProductIcon product={product} className="size-3.5" />
              {findProduct(product).name}
            </>
          ) : undefined
        }
      />
      <EmptyState
        icon={Sparkles}
        title="Em breve"
        description="Estamos construindo esta área. Assim que estiver pronta, ela aparece aqui."
      />
    </>
  );
}
