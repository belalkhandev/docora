import { Link, usePage } from "@inertiajs/react";
import { CloudOff } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";

/** Shown without internet in place of a page this computer does not keep. */
export function OfflinePage({ home, works }: { home: { href: string; label: string }; works: string }) {
  const { url, props } = usePage<{ reason?: string }>();

  return (
    <>
      <PageHeader title="No internet" />
      <Card className="flex flex-col items-center px-6 py-14 text-center">
        <span className="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
          <CloudOff className="h-6 w-6" />
        </span>
        <p className="mt-4 text-base font-semibold text-slate-900">{props.reason ?? "This page needs the internet."}</p>
        <p className="mt-1 max-w-md text-sm text-slate-500">{works}</p>
        <div className="mt-5 flex flex-wrap justify-center gap-2">
          <a href={url} className={buttonStyles({ variant: "secondary" })}>
            Try again
          </a>
          <Link href={home.href} className={buttonStyles()}>
            {home.label}
          </Link>
        </div>
      </Card>
    </>
  );
}
