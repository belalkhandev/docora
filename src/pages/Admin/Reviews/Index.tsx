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
import { queryString } from "@/lib/admin";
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
          <ul className="divide-y divide-slate-100">
            {reviews.data.map((review) => (
              <li key={review.id} className="px-5 py-4 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-700">
                    <strong className="text-slate-900">{review.patientName}</strong>
                    <span>→</span>
                    <a href={routes.doctorProfile(review.doctorSlug)} target="_blank" rel="noreferrer" className="text-brand-700 hover:underline">
                      {review.doctorName}
                    </a>
                    <span className="inline-flex items-center gap-1">
                      <Star className="h-3.5 w-3.5 fill-amber-400 text-amber-400" />
                      {review.rating}
                    </span>
                    {review.verified ? <Badge tone="success">Verified</Badge> : null}
                    {review.status === "hidden" ? <Badge>Hidden</Badge> : null}
                  </p>
                  <Button size="sm" variant="secondary" disabled={isPending} onClick={() => toggle(review)}>
                    {review.status === "published" ? "Hide" : "Show"}
                  </Button>
                </div>
                <p className="mt-2 text-sm text-slate-600">{review.comment}</p>
              </li>
            ))}
          </ul>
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
