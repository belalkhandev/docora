"use client";

import { useTransition } from "react";
import Link from "next/link";
import { Pencil, Trash2 } from "lucide-react";
import { deleteBlog } from "@/actions/blogs";
import { Button, buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { toastAction } from "@/lib/toast";

export function BlogRowActions({ id, title }: { id: number; title: string }) {
  const [isPending, startTransition] = useTransition();

  function handleDelete() {
    if (!window.confirm(`Delete "${title}"? This cannot be undone.`)) return;
    startTransition(async () => {
      await toastAction(deleteBlog(id), "Deleting article…");
    });
  }

  return (
    <div className="flex justify-end gap-1">
      <Link
        href={routes.dashboardBlogEdit(id)}
        aria-label={`Edit ${title}`}
        className={buttonStyles({ variant: "ghost", size: "icon" })}
      >
        <Pencil className="h-4 w-4" />
      </Link>
      <Button
        variant="danger"
        size="icon"
        disabled={isPending}
        onClick={handleDelete}
        aria-label={`Delete ${title}`}
      >
        <Trash2 className="h-4 w-4" />
      </Button>
    </div>
  );
}
