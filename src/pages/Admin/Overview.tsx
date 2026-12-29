import { Head } from "@inertiajs/react";
import Link from "next/link";
import { useTransition } from "react";
import { approveDoctor } from "@/actions/admin";
import { PageHeader } from "@/components/layout/page-header";
import { Button, buttonStyles } from "@/components/ui/button";
import { Card, CardHeader } from "@/components/ui/card";
import { routes } from "@/config/site";
import { queryString } from "@/lib/admin";
import { camel } from "@/lib/api/client";
import { toastAction } from "@/lib/toast";
import { capitalize } from "@/lib/utils";
import type { AdminPending } from "@/types/admin";

interface Props {
  doctorStats: Record<string, number>;
  pending: unknown;
  totals: { users: number; appointments_today: number; reviews: number; claims: number };
}

function Tile({ label, value, href }: { label: string; value: number; href?: string }) {
  const body = (
    <>
      <p className="text-sm text-slate-500">{label}</p>
      <p className="mt-2 text-3xl font-semibold text-slate-900">{value}</p>
    </>
  );

  if (!href) return <Card className="p-5">{body}</Card>;

  return (
    <Link href={href} className="block rounded-lg border border-slate-200 bg-white p-5 transition-colors hover:border-brand-400">
      {body}
    </Link>
  );
}

export default function AdminOverview({ doctorStats, pending: rawPending, totals }: Props) {
  const pending = camel<AdminPending[]>(rawPending);
  const [isPending, startTransition] = useTransition();

  function approve(id: number) {
    startTransition(async () => {
      await toastAction(approveDoctor(id), "Approving…");
    });
  }

  return (
    <>
      <Head title="Overview · Admin" />
      <PageHeader title="Overview" />
      <div className="space-y-5">
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          {Object.entries(doctorStats).map(([status, count]) => (
            <Tile key={status} label={`${capitalize(status)} doctors`} value={count} href={`${routes.adminDoctors}${queryString({ status })}`} />
          ))}
          <Tile label="Users" value={totals.users} />
          <Tile label="Appointments today" value={totals.appointments_today} />
          <Tile label="Reviews" value={totals.reviews} />
          <Tile label="Profile claims waiting" value={totals.claims} href={`${routes.adminClaims}${queryString({ status: "pending" })}`} />
        </div>

        <Card>
          <CardHeader title="Awaiting approval" description="Doctors who finished their profile and are waiting to be published." />
          {pending.length === 0 ? (
            <p className="px-6 py-10 text-center text-sm text-slate-500">Nothing is waiting for review.</p>
          ) : (
            <ul className="divide-y divide-slate-100">
              {pending.map((doctor) => (
                <li key={doctor.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                  <div className="min-w-0">
                    <p className="text-sm font-medium text-slate-900">
                      {doctor.name} <span className="font-normal text-slate-500">· {doctor.specialty}</span>
                    </p>
                    <p className="text-xs text-slate-500">
                      {doctor.email} · Reg. {doctor.registrationNumber}
                    </p>
                  </div>
                  <div className="flex gap-2">
                    <Link href={routes.adminDoctorEdit(doctor.id)} className={buttonStyles({ variant: "secondary", size: "sm" })}>
                      Review
                    </Link>
                    <Button size="sm" disabled={isPending} onClick={() => approve(doctor.id)}>
                      Approve
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          )}
        </Card>
      </div>
    </>
  );
}
