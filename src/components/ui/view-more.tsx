"use client";

import { Children, useState, type ReactNode } from "react";
import { ChevronDown, LoaderCircle } from "lucide-react";
import { useI18n } from "@/i18n/provider";
import { cn } from "@/lib/utils";

export const PAGE_SIZE = 8;

export function useProgressive(total: number, step = PAGE_SIZE, initial = step) {
  const [visible, setVisible] = useState(initial);

  return {
    visible: Math.min(visible, total),
    remaining: Math.max(0, total - visible),
    showMore: () => setVisible((current) => current + step),
  };
}

interface ViewMoreButtonProps {
  onClick: () => void;
  remaining?: number;
  loading?: boolean;
  className?: string;
}

export function ViewMoreButton({ onClick, remaining, loading = false, className }: ViewMoreButtonProps) {
  const { t, f } = useI18n();

  return (
    <div className={cn("mt-6 flex justify-center", className)}>
      <button
        type="button"
        onClick={onClick}
        disabled={loading}
        className="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700 disabled:opacity-60"
      >
        {loading ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <ChevronDown className="h-4 w-4" />}
        {t.common.viewMore}
        {remaining ? <span className="text-slate-400">({f.number(remaining)})</span> : null}
      </button>
    </div>
  );
}

interface ProgressiveGridProps {
  children: ReactNode;
  className?: string;
  step?: number;
}

export function ProgressiveGrid({ children, className, step = PAGE_SIZE }: ProgressiveGridProps) {
  const items = Children.toArray(children);
  const { visible, remaining, showMore } = useProgressive(items.length, step);

  return (
    <>
      <div className={className}>{items.slice(0, visible)}</div>
      {remaining > 0 ? <ViewMoreButton onClick={showMore} remaining={remaining} /> : null}
    </>
  );
}

interface ProgressiveTbodyProps {
  children: ReactNode;
  colSpan: number;
  className?: string;
  step?: number;
}

export function ProgressiveTbody({ children, colSpan, className, step = PAGE_SIZE }: ProgressiveTbodyProps) {
  const rows = Children.toArray(children);
  const { visible, remaining, showMore } = useProgressive(rows.length, step);

  return (
    <tbody className={className}>
      {rows.slice(0, visible)}
      {remaining > 0 ? (
        <tr>
          <td colSpan={colSpan} className="px-5 py-4">
            <ViewMoreButton onClick={showMore} remaining={remaining} className="mt-0" />
          </td>
        </tr>
      ) : null}
    </tbody>
  );
}
