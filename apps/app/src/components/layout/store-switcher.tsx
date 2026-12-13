"use client";

import { Check, ChevronsUpDown, Plus, Store } from "lucide-react";
import Link from "next/link";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { useAuth } from "@/lib/auth/auth-provider";
import { ROLE_LABELS } from "@/lib/labels";
import { classNames } from "@/lib/utils";

export function StoreSwitcher({ className }: { className?: string }) {
  const { stores, activeStore, setActiveStore } = useAuth();

  if (stores.length === 0) {
    return (
      <Link
        href="/lojas/nova"
        className={classNames(
          "inline-flex h-9 items-center gap-2 rounded-md border border-dashed border-border px-3 text-sm text-muted hover:text-foreground",
          className,
        )}
      >
        <Plus className="size-4" aria-hidden /> Criar loja
      </Link>
    );
  }

  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        className={classNames(
          "inline-flex h-9 max-w-64 items-center gap-2 rounded-md border border-border bg-surface px-3 text-sm hover:bg-surface-raised",
          className,
        )}
        aria-label={`Loja ativa: ${activeStore?.storeName ?? "nenhuma"}. Trocar loja`}
      >
        <Store className="size-4 text-primary" aria-hidden />
        <span className="truncate font-medium">{activeStore?.storeName ?? "Selecione"}</span>
        <ChevronsUpDown className="ml-auto size-4 text-muted" aria-hidden />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start" className="w-64">
        <DropdownMenuLabel>Suas lojas</DropdownMenuLabel>
        {stores.map((store) => (
          <DropdownMenuItem key={store.storeId} onSelect={() => setActiveStore(store.storeId)}>
            <span className="flex min-w-0 flex-1 flex-col">
              <span className="truncate">{store.storeName}</span>
              <span className="text-xs text-muted">{ROLE_LABELS[store.role]}</span>
            </span>
            {store.storeId === activeStore?.storeId ? (
              <Check className="!text-primary" aria-label="Loja ativa" />
            ) : null}
          </DropdownMenuItem>
        ))}
        <DropdownMenuSeparator />
        <DropdownMenuItem asChild>
          <Link href="/lojas/nova">
            <Plus aria-hidden /> Criar outra loja
          </Link>
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
