import { Head, Link, usePage } from "@inertiajs/react";
import { CloudOff } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { buttonStyles } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import { routes } from "@/config/site";

/** Shown without internet in place of a page this computer does not keep. */
export default function Offline() {
  const { url, props } = usePage<{ panel: { kind: string } | null; reason?: string }>();
  const home = props.panel?.kind === "assistant" ? routes.dashboardAppointments : routes.dashboard;

  return (
    <>
      <Head title="No internet · Dashboard" />
      <PageHeader title="No internet" />
      <Card className="flex flex-col items-center px-6 py-14 text-center">
        <span className="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
          <CloudOff className="h-6 w-6" />
        </span>
        <p className="mt-4 text-base font-semibold text-slate-900">{props.reason ?? "This page needs the internet."}</p>
        <p className="mt-1 max-w-md text-sm text-slate-500">
          Appointments, patients and prescriptions of the last 90 days work without it.
        </p>
        <div className="mt-5 flex flex-wrap justify-center gap-2">
          <a href={url} className={buttonStyles({ variant: "secondary" })}>
            Try again
          </a>
          <Link href={home} className={buttonStyles()}>
            Go to the dashboard
          </Link>
        </div>
      </Card>
    </>
  );
}
