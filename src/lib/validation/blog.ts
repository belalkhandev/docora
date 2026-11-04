import { z } from "zod";
import { BLOG_STATUSES } from "@/types/blog";
import { required } from "./shared";

export const blogSchema = z.object({
  title: required(160),
  category: required(60),
  excerpt: z.string().trim().min(20, "Write at least 20 characters").max(300),
  coverImageUrl: z
    .union([z.url("Enter a valid image URL"), z.literal(""), z.null()])
    .transform((value) => value || null),
  status: z.enum(BLOG_STATUSES),
  contentHtml: z
    .string()
    .refine((html) => html.replace(/<[^>]+>/g, "").trim().length >= 50, "Write at least 50 characters"),
});
