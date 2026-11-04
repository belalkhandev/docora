"use client";

import { BadgeCheck } from "lucide-react";
import {
  PAGE_SIZE,
  ViewMoreButton,
  useProgressive,
} from "@/components/ui/view-more";
import { useI18n } from "@/i18n/provider";
import { cn, getInitials } from "@/lib/utils";
import type { Review } from "@/types/review";
import { Stars } from "./stars";

export function ReviewList({
  reviews,
  showVerified = true,
  initial,
  compact = false,
}: {
  reviews: Review[];
  showVerified?: boolean;
  initial?: number;
  compact?: boolean;
}) {
  const { t, f } = useI18n();
  const copy = t.doctorSite.reviewSection;
  const { visible, remaining, showMore } = useProgressive(
    reviews.length,
    PAGE_SIZE,
    initial,
  );

  if (reviews.length === 0) {
    return (
      <p className="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
        {copy.noReviews}
      </p>
    );
  }

  return (
    <div>
      <ul className="grid gap-4 md:grid-cols-2">
        {reviews.slice(0, visible).map((review) => {
          const [first = "", ...rest] = review.patientName.split(" ");

          return (
            <li
              key={review.id}
              className={cn(
                "flex flex-col rounded-xl border border-slate-200 bg-white",
                compact ? "p-4" : "p-5",
              )}
            >
              <div className="flex items-start gap-3">
                <span
                  aria-hidden
                  className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700"
                >
                  {getInitials(first, rest.join(" "))}
                </span>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-semibold text-slate-900">
                    {review.patientName}
                  </p>
                  <p className="text-xs text-slate-500">
                    {f.date(review.createdAt)}
                  </p>
                </div>
                <Stars value={review.rating} />
              </div>
              {review.comment ? (
                <p
                  className={cn(
                    "flex-1 text-sm leading-6 text-slate-700",
                    compact ? "mt-2 line-clamp-3" : "mt-3",
                  )}
                >
                  {review.comment}
                </p>
              ) : null}
              {showVerified && review.verified ? (
                <p
                  className={cn(
                    "inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700",
                    compact ? "mt-2" : "mt-3",
                  )}
                >
                  <BadgeCheck className="h-3.5 w-3.5" />
                  {copy.verified}
                </p>
              ) : null}
            </li>
          );
        })}
      </ul>
      {remaining > 0 ? (
        <ViewMoreButton onClick={showMore} remaining={remaining} />
      ) : null}
    </div>
  );
}
