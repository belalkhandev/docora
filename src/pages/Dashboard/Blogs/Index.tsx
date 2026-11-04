import { Head, Link } from "@inertiajs/react";
import { ExternalLink, FilePenLine, Plus } from "lucide-react";
import { BlogRowActions } from "@/components/blog/blog-row-actions";
import { PageHeader } from "@/components/layout/page-header";
import { Badge } from "@/components/ui/badge";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { ProgressiveTbody } from "@/components/ui/view-more";
import { routes } from "@/config/site";
import { mapBlog } from "@/lib/map";
import { formatDate } from "@/lib/utils";

interface Props {
  posts: unknown[];
  doctor: { slug: string; status: string };
}

const headCell = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500";
const cell = "px-5 py-4 text-sm text-slate-600";

export default function BlogsIndex({ posts: raw, doctor }: Props) {
  const posts = raw.map(mapBlog);

  return (
    <>
      <Head title="Articles · Dashboard" />
      <PageHeader
        title="Articles"
        actions={
          <Link href={routes.dashboardBlogNew} className={buttonStyles()}>
            <Plus className="h-4 w-4" />
            New article
          </Link>
        }
      />
      <Card>
        {posts.length === 0 ? (
          <div className="flex flex-col items-center px-6 py-16 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-700">
              <FilePenLine className="h-6 w-6" />
            </span>
            <p className="mt-4 text-base font-semibold text-slate-900">No articles yet</p>
            <p className="mt-1 max-w-sm text-sm text-slate-500">
              Share advice patients often ask you for. Articles help new patients find and trust you.
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[720px] border-collapse">
              <thead className="border-b border-slate-100 bg-slate-50/60">
                <tr>
                  <th className={headCell}>Title</th>
                  <th className={headCell}>Category</th>
                  <th className={headCell}>Status</th>
                  <th className={headCell}>Date</th>
                  <th className={`${headCell} text-right`}>Actions</th>
                </tr>
              </thead>
              <ProgressiveTbody colSpan={5} className="divide-y divide-slate-100">
                {posts.map((post) => (
                  <tr key={post.id}>
                    <td className={cell}>
                      <span className="block font-semibold text-slate-900">{post.title}</span>
                      {post.status === "published" && doctor.status === "published" ? (
                        <Link
                          href={routes.doctorBlog(doctor.slug, post.slug)}
                          target="_blank"
                          className="mt-0.5 inline-flex items-center gap-1 text-xs text-brand-700 hover:underline"
                        >
                          View on profile
                          <ExternalLink className="h-3 w-3" />
                        </Link>
                      ) : null}
                    </td>
                    <td className={cell}>{post.category}</td>
                    <td className={cell}>
                      <Badge tone={post.status === "published" ? "success" : "neutral"}>{post.status === "published" ? "Published" : "Draft"}</Badge>
                    </td>
                    <td className={`${cell} whitespace-nowrap`}>{formatDate(post.publishedAt)}</td>
                    <td className={cell}>
                      <BlogRowActions id={post.id} title={post.title} />
                    </td>
                  </tr>
                ))}
              </ProgressiveTbody>
            </table>
          </div>
        )}
      </Card>
    </>
  );
}
