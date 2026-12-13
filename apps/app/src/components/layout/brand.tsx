import Image from "next/image";
import Link from "next/link";
import { classNames } from "@/lib/utils";

/** Logo VitrineIA (wordmark branco, para fundos escuros). */
export function BrandLogo({ className, href = "/" }: { className?: string; href?: string }) {
  return (
    <Link
      href={href}
      className={classNames("inline-flex items-center rounded-md", className)}
      aria-label="VitrineIA, ir para o início"
    >
      <Image src="/logo.png" alt="VitrineIA" width={140} height={29} priority />
    </Link>
  );
}

export function BrandMark({ className, size = 32 }: { className?: string; size?: number }) {
  return (
    <Image
      src="/vitrineia-cart.png"
      alt=""
      aria-hidden
      width={size}
      height={Math.round((size * 625) / 698)}
      className={className}
    />
  );
}
