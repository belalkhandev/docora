import { router, usePage } from "@inertiajs/react";
import { useMemo } from "react";

export function usePathname(): string {
  const url = usePage().url;
  return url.split("?")[0] || "/";
}

export function useSearchParams(): URLSearchParams {
  const url = usePage().url;
  return useMemo(() => new URLSearchParams(url.includes("?") ? url.split("?")[1] : ""), [url]);
}

export function useRouter() {
  return useMemo(
    () => ({
      push: (href: string, _options?: unknown) => router.visit(href),
      replace: (href: string, _options?: unknown) => router.visit(href, { replace: true }),
      refresh: () => router.reload(),
      back: () => window.history.back(),
      prefetch: () => undefined,
    }),
    [],
  );
}

export function redirect(href: string): never {
  window.location.assign(href);
  throw new Error("redirect");
}

export function notFound(): never {
  throw new Error("not-found");
}
