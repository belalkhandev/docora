import { Head } from "@inertiajs/react";
import { BlogForm } from "@/components/blog/blog-form";
import { PageHeader } from "@/components/layout/page-header";
import { mapBlog } from "@/lib/map";

export default function BlogFormPage({ post: raw }: { post: unknown | null }) {
  const post = raw ? mapBlog(raw) : null;

  return (
    <>
      <Head title={`${post ? "Edit" : "New"} article · Dashboard`} />
      <PageHeader title={post ? "Edit article" : "New article"} />
      <BlogForm
        id={post?.id ?? null}
        initialValues={{
          title: post?.title ?? "",
          excerpt: post?.excerpt ?? "",
          category: post?.category ?? "",
          coverImageUrl: post?.coverImageUrl ?? null,
          status: post?.status ?? "published",
          contentHtml: post?.contentHtml ?? "",
        }}
      />
    </>
  );
}
