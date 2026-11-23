import { Link } from "@inertiajs/react";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { buttonStyles } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { PaginationMeta } from "@/types/api";

interface PagerProps {
  meta: PaginationMeta;
  hrefForPage: (page: number) => string;
  noun?: string;
  className?: string;
}

export function pageWindow(current: number, last: number): (number | "gap")[] {
  if (last <= 7) return Array.from({ length: last }, (_, index) => index + 1);

  const pages = new Set([1, last, current - 1, current, current + 1]);
  if (current <= 3) [2, 3, 4].forEach((page) => pages.add(page));
  if (current >= last - 2) [last - 3, last - 2, last - 1].forEach((page) => pages.add(page));

  const sorted = [...pages].filter((page) => page >= 1 && page <= last).sort((a, b) => a - b);

  return sorted.flatMap((page, index) => (index > 0 && page - sorted[index - 1] > 1 ? ["gap" as const, page] : [page]));
}

export function Pager({ meta, hrefForPage, noun = "results", className }: PagerProps) {
  const { currentPage, lastPage, total, from, to } = meta;
  const step = (disabled: boolean) => buttonStyles({ variant: "secondary", size: "icon", className: cn(disabled && "pointer-events-none opacity-50") });

  if (total === 0) return null;

  return (
    <div className={cn("flex flex-col items-center justify-between gap-3 sm:flex-row", className)}>
      <p className="text-sm text-slate-500">
        Showing <span className="font-medium text-slate-900">{from}</span>–<span className="font-medium text-slate-900">{to}</span> of{" "}
        <span className="font-medium text-slate-900">{total}</span> {noun}
      </p>
      {lastPage > 1 ? (
        <nav aria-label="Pagination" className="flex items-center gap-1">
          <Link
            href={hrefForPage(Math.max(1, currentPage - 1))}
            preserveScroll
            aria-label="Previous page"
            aria-disabled={currentPage === 1}
            className={step(currentPage === 1)}
          >
            <ChevronLeft className="h-4 w-4" />
          </Link>
          {pageWindow(currentPage, lastPage).map((page, index) =>
            page === "gap" ? (
              <span key={`gap-${index}`} className="px-1 text-sm text-slate-400">
                …
              </span>
            ) : (
              <Link
                key={page}
                href={hrefForPage(page)}
                preserveScroll
                aria-current={page === currentPage ? "page" : undefined}
                className={buttonStyles({ variant: page === currentPage ? "primary" : "ghost", size: "icon", className: "text-sm" })}
              >
                {page}
              </Link>
            ),
          )}
          <Link
            href={hrefForPage(Math.min(lastPage, currentPage + 1))}
            preserveScroll
            aria-label="Next page"
            aria-disabled={currentPage === lastPage}
            className={step(currentPage === lastPage)}
          >
            <ChevronRight className="h-4 w-4" />
          </Link>
        </nav>
      ) : null}
    </div>
  );
}
