import type { Metadata } from "next";
import { InvitationView } from "@/components/auth/invitation-view";

export const metadata: Metadata = { title: "Convite" };

export default async function Page({ params }: { params: Promise<{ token: string }> }) {
  const { token } = await params;
  return <InvitationView token={token} />;
}
