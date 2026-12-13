import Image from "next/image";
import Link from "next/link";

export function Logo({ className }: { className?: string }) {
  return (
    <Link href="/" className={className} aria-label="VitrineIA, página inicial">
      <Image src="/logo.png" alt="VitrineIA" width={147} height={30} priority />
    </Link>
  );
}
