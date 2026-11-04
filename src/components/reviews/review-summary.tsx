"use client";

import { Star } from "lucide-react";
import { fill } from "@/i18n/format";
import { useI18n } from "@/i18n/provider";
import { RATINGS, type ReviewSummary } from "@/types/review";
import { Stars } from "./stars";

export function ReviewSummaryCard({ summary }: { summary: ReviewSummary }) {
  const { t, f } = useI18n();
  const copy = t.doctorSite.reviewSection;

  return (
    <div className="rounded-xl border border-slate-200 bg-white p-6">
      <div className="flex items-end gap-3">
        <span className="font-display text-6xl font-bold leading-none text-slate-900">
          {summary.count > 0 ? f.rating(summary.average) : "—"}
        </span>
        <span className="pb-1 text-sm text-slate-500">{copy.outOf}</span>
      </div>
      <Stars value={summary.average} size="h-5 w-5" className="mt-3" />
      <p className="mt-2 text-sm text-slate-500">
        {fill(copy.basedOn, { count: f.number(summary.count) })}
      </p>

      <ul className="mt-5 space-y-2" aria-label={copy.eyebrow}>
        {RATINGS.map((rating) => {
          const share =
            summary.count > 0
              ? (summary.distribution[rating] / summary.count) * 100
              : 0;

          return (
            <li
              key={rating}
              className="flex items-center gap-3 text-xs text-slate-600"
            >
              <span
                className="flex w-8 shrink-0 items-center gap-0.5 tabular-nums"
                aria-label={fill(copy.starsLabel, { count: f.number(rating) })}
              >
                {f.number(rating)}
                <Star className="h-3 w-3 fill-accent-500 text-accent-500" />
              </span>
              <span className="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                <span
                  className="block h-full rounded-full bg-accent-500"
                  style={{ width: `${share}%` }}
                />
              </span>
              <span className="w-8 shrink-0 text-right tabular-nums text-slate-400">
                {f.number(summary.distribution[rating])}
              </span>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
