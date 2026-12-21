import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import { buttonStyles } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { PaginationMeta } from "@/types/api";

interface PaginationProps {
  meta: PaginationMeta;
  hrefForPage: (page: number) => string;
  noun?: string;
}

function pagesAround(current: number, last: number): (number | "before" | "after")[] {
  if (last <= 7) return Array.from({ length: last }, (_, index) => index + 1);

  const from = Math.max(2, Math.min(current - 1, last - 4));
  const to = Math.min(last - 1, Math.max(current + 1, 5));

  return [1, ...(from > 2 ? (["before"] as const) : []), ...Array.from({ length: to - from + 1 }, (_, index) => from + index), ...(to < last - 1 ? (["after"] as const) : []), last];
}

export function Pagination({ meta, hrefForPage, noun = "doctors" }: PaginationProps) {
  const { currentPage, lastPage, total, from, to } = meta;
  const pages = pagesAround(currentPage, lastPage);
  const step = (disabled: boolean) =>
    buttonStyles({
      variant: "secondary",
      size: "icon",
      className: cn(disabled && "pointer-events-none opacity-50"),
    });

  return (
    <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 sm:flex-row">
      <p className="text-sm text-slate-500">
        Showing <span className="font-medium text-slate-900">{from}</span>–
        <span className="font-medium text-slate-900">{to}</span> of{" "}
        <span className="font-medium text-slate-900">{total}</span> {noun}
      </p>
      {lastPage > 1 ? (
        <nav aria-label="Pagination" className="flex items-center gap-1">
          <Link
            href={hrefForPage(Math.max(1, currentPage - 1))}
            aria-label="Previous page"
            aria-disabled={currentPage === 1}
            className={step(currentPage === 1)}
          >
            <ChevronLeft className="h-4 w-4" />
          </Link>
          {pages.map((page) =>
            typeof page === "string" ? (
              <span key={page} aria-hidden className="px-1 text-sm text-slate-400">
                …
              </span>
            ) : (
            <Link
              key={page}
              href={hrefForPage(page)}
              aria-current={page === currentPage ? "page" : undefined}
              className={buttonStyles({
                variant: page === currentPage ? "primary" : "ghost",
                size: "icon",
                className: "text-sm",
              })}
            >
              {page}
            </Link>
            ),
          )}
          <Link
            href={hrefForPage(Math.min(lastPage, currentPage + 1))}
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
