import { Link as InertiaLink } from "@inertiajs/react";
import { forwardRef, type AnchorHTMLAttributes } from "react";

type Props = Omit<AnchorHTMLAttributes<HTMLAnchorElement>, "href"> & {
  href: string | { pathname: string };
  prefetch?: boolean;
  scroll?: boolean;
  replace?: boolean;
};

const Link = forwardRef<HTMLAnchorElement, Props>(function Link(
  { href, prefetch: _prefetch, scroll: _scroll, replace, ...rest },
  ref,
) {
  const target = typeof href === "string" ? href : href.pathname;

  if (/^(https?:|mailto:|tel:|#)/.test(target)) {
    return <a ref={ref} href={target} {...rest} />;
  }

  return <InertiaLink ref={ref} href={target} replace={replace} {...(rest as object)} />;
});

export default Link;
