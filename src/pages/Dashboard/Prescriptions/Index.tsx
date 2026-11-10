import { Head, Link } from "@inertiajs/react";
import { FileCheck2, FilePen, FilePlus2, FileX2, LayoutTemplate, Settings, Stethoscope } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { PrescriptionFilters } from "@/components/prescription/list/filters";
import { PrescriptionResults } from "@/components/prescription/list/results";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
import { camel } from "@/lib/api/client";
import { buildRxListQuery } from "@/lib/prescription/list-params";
import type { Paginated } from "@/types/api";
import type { RxListParams, RxOverview, RxStatus, RxSummary } from "@/types/prescription";

interface Props {
  overview: RxOverview;
  prescriptions: unknown;
  filters: { search: string | null; status: RxStatus | null; from: string | null; to: string | null; page: number; per_page: number };
}

export default function PrescriptionsIndex({ overview: rawOverview, prescriptions, filters }: Props) {
  const overview = camel<RxOverview>(rawOverview);
  const list = camel<Paginated<RxSummary>>(prescriptions);
  const params: RxListParams = {
    search: filters.search ?? undefined,
    status: filters.status ?? undefined,
    from: filters.from ?? undefined,
    to: filters.to ?? undefined,
    page: filters.page,
    perPage: filters.per_page,
  };
  const filtered = !!(params.search || params.status || params.from || params.to);
  const href = (status?: RxStatus) => `${routes.rxList}${buildRxListQuery({ status })}`;
  const cards = [
    { icon: FilePen, label: "Open drafts", value: overview.drafts, tone: "text-amber-600 bg-amber-50", href: href("draft") },
    { icon: FileCheck2, label: "Finalized today", value: overview.finalizedToday, tone: "text-emerald-600 bg-emerald-50", href: href("finalized") },
    { icon: LayoutTemplate, label: "This month", value: overview.finalizedThisMonth, tone: "text-blue-600 bg-blue-50", href: href() },
    { icon: FileX2, label: "Voided", value: overview.voided, tone: "text-red-600 bg-red-50", href: href("voided") },
  ];

  return (
    <div className="space-y-4">
      <Head title="All prescriptions · Dashboard" />
      <PageHeader
        title="All prescriptions"
        actions={
          <>
            <Link href={routes.rxTemplates} className={buttonStyles({ variant: "secondary" })}>
              <LayoutTemplate className="h-4 w-4" />
              Templates
            </Link>
            <Link href={routes.rxWriteNew} className={buttonStyles()}>
              <FilePlus2 className="h-4 w-4" />
              New prescription
            </Link>
            <Link
              href={routes.rxLayout}
              title="Prescription settings"
              aria-label="Prescription settings"
              className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-[#136AFB] bg-white text-[#136AFB] hover:bg-blue-50"
            >
              <Settings className="h-[18px] w-[18px]" strokeWidth={1.8} />
            </Link>
          </>
        }
      />

      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {cards.map((card) => (
          <Link key={card.label} href={card.href} className="flex items-center gap-3 rounded-2xl bg-white p-4 text-left ring-1 ring-gray-100 transition hover:ring-blue-200">
            <span className={`flex h-9 w-9 items-center justify-center rounded-md ${card.tone}`}>
              <card.icon className="h-[18px] w-[18px]" />
            </span>
            <span>
              <span className="block text-xl font-semibold text-gray-900">{card.value}</span>
              <span className="block text-xs text-gray-500">{card.label}</span>
            </span>
          </Link>
        ))}
      </div>

      <PrescriptionFilters values={params} />

      {list.data.length === 0 ? (
        <div className="rounded-2xl bg-white p-8 text-center ring-1 ring-gray-100">
          <Stethoscope className="mx-auto h-7 w-7 text-gray-300" />
          <p className="mt-3 text-sm font-semibold text-gray-900">{filtered ? "No prescriptions match these filters" : "No prescriptions yet"}</p>
          {!filtered ? (
            <>
              <p className="mx-auto mt-1 max-w-lg text-sm text-gray-500">Start from today&apos;s serials or write a new prescription for a walk-in patient.</p>
              <Link href={routes.rxWriteNew} className="mt-4 inline-flex rounded-sm bg-[#136AFB] px-4 py-2 text-sm font-medium text-white hover:bg-[#0f57d1]">
                New prescription
              </Link>
            </>
          ) : null}
        </div>
      ) : (
        <PrescriptionResults key={buildRxListQuery(params)} initial={list} params={params} />
      )}
    </div>
  );
}
