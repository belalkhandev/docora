export const BLOG_STATUSES = ["published", "draft"] as const;

export type BlogStatus = (typeof BLOG_STATUSES)[number];

export interface BlogPostSummary {
  id: number;
  slug: string;
  title: string;
  excerpt: string;
  category: string;
  coverImageUrl: string | null;
  readMinutes: number;
  status: BlogStatus;
  publishedAt: string;
}

export interface BlogPost extends BlogPostSummary {
  contentHtml: string;
}

export type BlogInput = Pick<
  BlogPost,
  "title" | "excerpt" | "category" | "coverImageUrl" | "status" | "contentHtml"
>;
