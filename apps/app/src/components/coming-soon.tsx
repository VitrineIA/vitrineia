import { Sparkles } from "lucide-react";
import { EmptyState } from "@/components/empty-state";
import { PageHeader } from "@/components/page-header";

/** Placeholder das telas de produto que ainda não têm spec implementada. */
export function ComingSoon({ title, description }: { title: string; description: string }) {
  return (
    <>
      <PageHeader title={title} description={description} />
      <EmptyState
        icon={Sparkles}
        title="Em breve"
        description="Estamos construindo esta área. Assim que estiver pronta, ela aparece aqui."
      />
    </>
  );
}
