import Link from "next/link";
import { usePathname } from "next/navigation";
import { siteConfig } from "@/config/site";
import { cn } from "@/lib/utils";

interface BrandProps {
  href?: string;
  tone?: "dark" | "light";
  compact?: boolean;
}

export function Brand({ href = "/", tone = "dark", compact = false }: BrandProps) {
  const light = tone === "light";
  const pathname = usePathname();

  return (
    <Link href={href} aria-label={siteConfig.name} aria-current={pathname === href ? "page" : undefined} className="inline-flex items-center">
      {compact ? (
        <img src="/images/icon.svg" alt={siteConfig.name} width={100} height={82} className="h-8 w-auto" />
      ) : light ? (
        <img src="/images/logo-white.svg" alt={siteConfig.name} width={300} height={82} className="h-10 w-auto" />
      ) : (
        <img src="/images/logo.svg" alt={siteConfig.name} width={300} height={82} className="h-10 w-auto" />
      )}
    </Link>
  );
}
