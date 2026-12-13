import type { Metadata } from "next";
import { CreateStoreForm } from "@/components/stores/create-store-form";

export const metadata: Metadata = { title: "Criar loja" };

export default function Page() {
  return <CreateStoreForm />;
}
