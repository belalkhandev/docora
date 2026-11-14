import { Head } from "@inertiajs/react";
import { Star } from "lucide-react";
import { useTransition } from "react";
import { setReviewVisible } from "@/actions/admin";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";
import { formatDateTime, queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import type { Paginated } from "@/types/api";
import type { AdminReview } from "@/types/admin";

interface Props {
  reviews: unknown;
  filters: { search: string | null; status: string | null };
}

export default function AdminReviews({ reviews: raw, filters }: Props) {
  const reviews = camel<Paginated<AdminReview>>(raw);
  const [isPending, startTransition] = useTransition();

  function toggle(review: AdminReview) {
    startTransition(async () => {
      await toastAction(setReviewVisible(review.id, review.status !== "published"), "Updating review…");
    });
  }

  return (
    <>
      <Head title="Reviews · Admin" />
      <PageHeader title="Reviews" />
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path="/admin/reviews"
            search={{ value: filters.search, placeholder: "Patient or doctor name" }}
            selects={[
              {
                name: "status",
                value: filters.status,
                placeholder: "All statuses",
                options: [
                  { value: "published", label: "Published" },
                  { value: "hidden", label: "Hidden" },
                ],
              },
            ]}
          />
        </div>
        {reviews.data.length === 0 ? (
          <p className="px-6 py-14 text-center text-sm text-slate-500">No reviews found.</p>
        ) : (
          <div role="table" aria-label="Reviews">
            <div role="row" className="hidden items-center gap-4 border-b border-slate-100 bg-slate-50/60 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 lg:flex">
              <span role="columnheader" className="w-40 shrink-0">Patient</span>
              <span role="columnheader" className="w-40 shrink-0">Doctor</span>
              <span role="columnheader" className="w-16 shrink-0">Rating</span>
              <span role="columnheader" className="min-w-0 flex-1">Review</span>
              <span role="columnheader" className="w-24 shrink-0">Status</span>
              <span role="columnheader" className="w-36 shrink-0">Date</span>
              <span role="columnheader" className="w-20 shrink-0 text-right">Action</span>
            </div>
            <div className="divide-y divide-slate-100">
              {reviews.data.map((review) => (
                <div key={review.id} role="row" className="flex flex-col gap-2 px-5 py-4 text-sm text-slate-600 lg:flex-row lg:items-start lg:gap-4">
                  <div role="cell" className="flex w-full shrink-0 flex-wrap items-center gap-2 font-medium text-slate-900 lg:w-40 lg:flex-col lg:items-start lg:gap-1">
                    {review.patientName}
                    {review.verified ? <Badge tone="success">Verified</Badge> : null}
                  </div>
                  <div role="cell" className="w-full shrink-0 lg:w-40">
                    <a href={routes.doctorProfile(review.doctorSlug)} target="_blank" rel="noreferrer" className="text-brand-700 hover:underline">
                      {review.doctorName}
                    </a>
                  </div>
                  <div role="cell" className="w-full shrink-0 lg:w-16">
                    <span className="inline-flex items-center gap-1 font-medium text-slate-800">
                      <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                      {review.rating}
                    </span>
                  </div>
                  <div role="cell" className="min-w-0 flex-1">
                    <p className="line-clamp-3 whitespace-pre-line">{review.comment}</p>
                  </div>
                  <div role="cell" className="w-full shrink-0 lg:w-24">
                    <Badge tone={review.status === "published" ? "success" : "neutral"}>{review.status === "published" ? "Published" : "Hidden"}</Badge>
                  </div>
                  <div role="cell" className="w-full shrink-0 text-slate-500 lg:w-36">
                    {review.createdAt ? formatDateTime(review.createdAt) : "-"}
                  </div>
                  <div role="cell" className="w-full shrink-0 lg:flex lg:w-20 lg:justify-end">
                    <Button size="sm" variant="secondary" disabled={isPending} onClick={() => toggle(review)}>
                      {review.status === "published" ? "Hide" : "Show"}
                    </Button>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
        <Pagination
          meta={reviews.meta}
          noun="reviews"
          hrefForPage={(page) => `/admin/reviews${queryString({ search: filters.search, status: filters.status, page })}`}
        />
      </Card>
    </>
  );
}
