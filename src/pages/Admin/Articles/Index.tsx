import { Head } from "@inertiajs/react";
import { useTransition } from "react";
import { setArticleStatus } from "@/actions/admin";
import { cell, DataTable } from "@/components/admin/data-table";
import { FilterBar } from "@/components/admin/filter-bar";
import { Pagination } from "@/components/doctors/pagination";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { Paginated } from "@/types/api";
import type { AdminPost } from "@/types/admin";

interface Props {
  posts: unknown;
  filters: { status: string | null };
}

export default function AdminArticles({ posts: raw, filters }: Props) {
  const posts = camel<Paginated<AdminPost>>(raw);
  const [isPending, startTransition] = useTransition();

  function toggle(post: AdminPost) {
    startTransition(async () => {
      await toastAction(setArticleStatus(post.id, post.status === "published" ? "draft" : "published"), "Updating article…");
    });
  }

  return (
    <>
      <Head title="Articles · Admin" />
      <PageHeader title="Articles" />
      <Card>
        <div className="border-b border-slate-100 p-4 sm:p-5">
          <FilterBar
            path="/admin/articles"
            selects={[
              {
                name: "status",
                value: filters.status,
                placeholder: "All statuses",
                options: [
                  { value: "published", label: "Published" },
                  { value: "draft", label: "Draft" },
                ],
              },
            ]}
          />
        </div>
        <DataTable
          headers={[{ label: "Title" }, { label: "Author" }, { label: "Status" }, { label: "", align: "right" }]}
          isEmpty={posts.data.length === 0}
          empty="No articles found."
        >
          {posts.data.map((post) => (
            <tr key={post.id}>
              <td className={cell}>
                <p className="font-medium text-slate-900">{post.title}</p>
                <p className="text-xs text-slate-500">{post.category}</p>
              </td>
              <td className={cell}>{post.author}</td>
              <td className={cell}>
                <Badge tone={post.status === "published" ? "success" : "neutral"}>{capitalize(post.status)}</Badge>
              </td>
              <td className={`${cell} text-right`}>
                <Button size="sm" variant="secondary" disabled={isPending} onClick={() => toggle(post)}>
                  {post.status === "published" ? "Unpublish" : "Publish"}
                </Button>
              </td>
            </tr>
          ))}
        </DataTable>
        <Pagination meta={posts.meta} noun="articles" hrefForPage={(page) => `/admin/articles${queryString({ status: filters.status, page })}`} />
      </Card>
    </>
  );
}
