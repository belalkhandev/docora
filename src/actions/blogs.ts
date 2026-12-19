import { failure } from "@/lib/actions";
import { submit, upload } from "@/lib/api/client";
import { routes } from "@/config/site";
import { snake } from "@/lib/api/client";
import type { ActionResult } from "@/types/api";
import type { BlogInput } from "@/types/blog";

export async function saveBlog(id: number | null, input: BlogInput): Promise<ActionResult> {
  try {
    await (id === null ? submit(routes.dashboardBlogs, "POST", snake(input)) : submit(`${routes.dashboardBlogs}/${id}`, "PUT", snake(input)));
    return { ok: true, message: input.status === "published" ? "Article published." : "Draft saved." };
  } catch (error) {
    return failure(error);
  }
}

export async function uploadArticleImage(file: File): Promise<string> {
  const body = new FormData();
  body.append("image", file);

  return (await upload<{ url: string }>(`${routes.dashboardBlogs}/images`, body)).url;
}

export async function deleteBlog(id: number): Promise<ActionResult> {
  try {
    await submit(`${routes.dashboardBlogs}/${id}`, "DELETE");
    return { ok: true, message: "Article deleted." };
  } catch (error) {
    return failure(error);
  }
}
