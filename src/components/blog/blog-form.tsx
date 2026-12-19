"use client";

import { useState, useTransition, type FormEvent } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { LoaderCircle } from "lucide-react";
import { saveBlog, uploadArticleImage } from "@/actions/blogs";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardBody, CardHeader } from "@/components/ui/card";
import { Field, Input, Select, Textarea } from "@/components/ui/field";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import { BLOG_STATUSES, type BlogInput, type BlogStatus } from "@/types/blog";
import { RichTextEditor } from "@/components/forms/rich-text-editor";

interface BlogFormProps {
  id: number | null;
  initialValues: BlogInput;
}

export function BlogForm({ id, initialValues }: BlogFormProps) {
  const router = useRouter();
  const [values, setValues] = useState(initialValues);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [isPending, startTransition] = useTransition();
  const errors = failure?.fieldErrors ?? {};

  function set<K extends keyof BlogInput>(key: K, value: BlogInput[K]) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    startTransition(async () => {
      const result = await toastAction(
        saveBlog(id, values),
        values.status === "published" ? "Publishing article…" : "Saving draft…",
      );
      if (result.ok) router.push(routes.dashboardBlogs);
      else setFailure(result);
    });
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
      <div className="space-y-6">
        <Card>
          <CardBody className="space-y-4">
            <Field label="Title" htmlFor="blog-title" error={errors.title}>
              <Input
                id="blog-title"
                value={values.title}
                onChange={(event) => set("title", event.target.value)}
                placeholder="e.g. High blood pressure: what the numbers mean"
                className="h-12 text-base font-semibold"
              />
            </Field>
            <Field
              label="Short summary"
              htmlFor="blog-excerpt"
              error={errors.excerpt}
              hint={`${values.excerpt.length}/300 · shown on article cards`}
            >
              <Textarea
                id="blog-excerpt"
                rows={3}
                value={values.excerpt}
                onChange={(event) => set("excerpt", event.target.value)}
              />
            </Field>
          </CardBody>
        </Card>

        <div>
          <p className="mb-2 text-sm font-medium text-slate-700">Article</p>
          <RichTextEditor
            label="Article content"
            value={values.contentHtml}
            onChange={(html) => set("contentHtml", html)}
            invalid={Boolean(errors.contentHtml)}
            onUploadImage={uploadArticleImage}
          />
          {errors.contentHtml ? (
            <p className="mt-1.5 text-xs text-rose-600">{errors.contentHtml}</p>
          ) : null}
        </div>
      </div>

      <div className="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <Card>
          <CardHeader title="Publish" />
          <CardBody className="space-y-4">
            <Field label="Status" htmlFor="blog-status" error={errors.status}>
              <Select
                id="blog-status"
                value={values.status}
                onChange={(event) => set("status", event.target.value as BlogStatus)}
              >
                {BLOG_STATUSES.map((status) => (
                  <option key={status} value={status}>
                    {capitalize(status)}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Category" htmlFor="blog-category" error={errors.category}>
              <Input
                id="blog-category"
                value={values.category}
                onChange={(event) => set("category", event.target.value)}
                placeholder="e.g. Heart health"
              />
            </Field>
            <Field
              label="Cover image URL (optional)"
              htmlFor="blog-cover"
              error={errors.coverImageUrl}
            >
              <Input
                id="blog-cover"
                type="url"
                value={values.coverImageUrl ?? ""}
                onChange={(event) => set("coverImageUrl", event.target.value || null)}
                placeholder="https://"
              />
            </Field>
            {failure && Object.keys(errors).length === 0 ? (
              <p role="alert" className="text-sm text-rose-600">
                {failure.message}
              </p>
            ) : null}
            <div className="flex gap-2 pt-2">
              <Link
                href={routes.dashboardBlogs}
                className={buttonStyles({ variant: "secondary", className: "flex-1" })}
              >
                Cancel
              </Link>
              <Button type="submit" disabled={isPending} className="flex-1">
                {isPending ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
                {values.status === "published" ? "Publish" : "Save draft"}
              </Button>
            </div>
          </CardBody>
        </Card>
      </div>
    </form>
  );
}
