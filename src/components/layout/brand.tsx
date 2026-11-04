import Link from "next/link";
import { Plus } from "lucide-react";
import { siteConfig } from "@/config/site";
import { cn } from "@/lib/utils";

interface BrandProps {
  href?: string;
  tone?: "dark" | "light";
  compact?: boolean;
}

export function Brand({ href = "/", tone = "dark", compact = false }: BrandProps) {
  const light = tone === "light";

  return (
    <Link href={href} aria-label={siteConfig.name} className="inline-flex items-center gap-2.5">
      <span
        className={cn(
          "flex h-8 w-8 shrink-0 items-center justify-center rounded-md",
          light ? "bg-white text-brand-700" : "bg-brand-600 text-white",
        )}
      >
        <Plus className="h-5 w-5" strokeWidth={2.75} />
      </span>
      {compact ? null : (
        <span
          className={cn(
            "font-display text-[1.35rem] font-bold leading-none tracking-tight",
            light ? "text-white" : "text-slate-900",
          )}
        >
          {siteConfig.name}
        </span>
      )}
    </Link>
  );
}
