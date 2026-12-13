import { Lock } from "lucide-react";
import { EmptyState } from "@/components/empty-state";

export function NoPermission({ description }: { description?: string }) {
  return (
    <EmptyState
      icon={Lock}
      title="Sem permissão"
      description={
        description ??
        "Seu papel nesta loja não dá acesso a esta área. Fale com um proprietário da loja se precisar."
      }
    />
  );
}
