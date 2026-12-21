import { router } from "@inertiajs/react";

const withoutHash = (url: string) => url.split("#")[0];

export function skipCurrentPageClicks() {
  document.addEventListener(
    "click",
    (event) => {
      if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      if (!(event.target instanceof Element)) return;

      const link = event.target.closest<HTMLAnchorElement>('a[aria-current="page"]');

      if (!link || withoutHash(link.href) !== withoutHash(window.location.href)) return;

      event.preventDefault();
      router.cancelAll({ async: false, prefetch: false });
    },
    { capture: true },
  );
}
