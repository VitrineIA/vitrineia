import { redirect } from "next/navigation";
import { ACTIVATE_HOME } from "@/lib/routes";

export default function Page() {
  redirect(ACTIVATE_HOME);
}
