import { Store } from "lucide-react";
import Link from "next/link";
import { EmptyState } from "@/components/empty-state";
import { Button } from "@/components/ui/button";

export function NoStore() {
  return (
    <EmptyState
      icon={Store}
      title="Você ainda não tem uma loja"
      description="Crie sua loja ou aceite um convite para acessar esta área."
      action={
        <Button asChild>
          <Link href="/lojas/nova">Criar loja</Link>
        </Button>
      }
    />
  );
}
