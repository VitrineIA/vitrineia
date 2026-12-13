import type { Metadata } from "next";
import { AccountPage } from "@/components/settings/account-page";

export const metadata: Metadata = { title: "Conta" };

export default function Page() {
  return <AccountPage />;
}
