import { AuthBrandPanel } from "@/components/layout/auth-brand-panel";
import { BrandLogo } from "@/components/layout/brand";

export default function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="grid min-h-dvh lg:grid-cols-2">
      <AuthBrandPanel />
      <main className="flex flex-col items-center justify-center bg-glow px-4 py-10 sm:px-8">
        <div className="mb-8 lg:hidden">
          <BrandLogo />
        </div>
        <div className="w-full max-w-md">{children}</div>
      </main>
    </div>
  );
}
