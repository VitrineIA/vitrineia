import { DashboardShell } from "@/components/layout/dashboard-shell";
import { RequireAuth } from "@/lib/auth/require-auth";

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  return (
    <RequireAuth>
      <DashboardShell>{children}</DashboardShell>
    </RequireAuth>
  );
}
