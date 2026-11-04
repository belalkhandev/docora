import { Head, Link } from "@inertiajs/react";
import { ExternalLink, MessageSquareText, Star, ThumbsUp, TrendingUp } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { ReviewList } from "@/components/reviews/review-list";
import { ReviewSummaryCard } from "@/components/reviews/review-summary";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { mapReview } from "@/lib/map";
import type { ReviewSummary } from "@/types/review";

interface Props {
  reviews: unknown[];
  summary: ReviewSummary;
  doctor: { slug: string; status: string };
}

const MONTH = 30 * 86_400_000;

export default function ReviewsIndex({ reviews: raw, summary: rawSummary, doctor }: Props) {
  const reviews = raw.map(mapReview);
  const summary = camel<ReviewSummary>(rawSummary);
  const since = Date.now() - MONTH;
  const recent = reviews.filter((review) => new Date(review.createdAt).getTime() >= since).length;
  const positive = summary.distribution[5] + summary.distribution[4];
  const cards = [
    { label: "Average rating", value: summary.count > 0 ? summary.average.toFixed(1) : "—", icon: Star, tone: "bg-accent-100 text-accent-500" },
    { label: "Total reviews", value: String(summary.count), icon: MessageSquareText, tone: "bg-brand-50 text-brand-700" },
    {
      label: "4–5 star reviews",
      value: summary.count > 0 ? `${Math.round((positive / summary.count) * 100)}%` : "—",
      icon: ThumbsUp,
      tone: "bg-emerald-50 text-emerald-700",
    },
    { label: "Last 30 days", value: String(recent), icon: TrendingUp, tone: "bg-violet-50 text-violet-700" },
  ];

  return (
    <>
      <Head title="Reviews · Dashboard" />
      <PageHeader
        title="Reviews"
        actions={
          doctor.status === "published" ? (
            <Link href={`${routes.doctorProfile(doctor.slug)}#reviews`} target="_blank" className={buttonStyles({ variant: "secondary" })}>
              <ExternalLink className="h-4 w-4" />
              View on public profile
            </Link>
          ) : null
        }
      />

      <div className="space-y-5">
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
          {cards.map(({ label, value, icon: Icon, tone }) => (
            <Card key={label} className="flex items-center gap-3 p-4">
              <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ${tone}`}>
                <Icon className="h-5 w-5" />
              </span>
              <div className="min-w-0">
                <p className="text-2xl font-semibold leading-7 text-slate-900">{value}</p>
                <p className="truncate text-xs text-slate-500">{label}</p>
              </div>
            </Card>
          ))}
        </div>

        <div className="grid gap-5 lg:grid-cols-[22rem_1fr] lg:items-start">
          <ReviewSummaryCard summary={summary} />
          <ReviewList reviews={reviews} />
        </div>
      </div>
    </>
  );
}
