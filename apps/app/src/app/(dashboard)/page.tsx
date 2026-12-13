import type { Metadata } from "next";
import { Overview } from "@/components/overview/overview";

export const metadata: Metadata = { title: "Visão geral" };

export default function HomePage() {
  return <Overview />;
}
