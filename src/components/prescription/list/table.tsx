"use client";

import { useRouter } from "next/navigation";
import { ChevronRight } from "lucide-react";
import { routes } from "@/config/site";
import { cn } from "@/lib/utils";
import type { RxStatus, RxSummary } from "@/types/prescription";
import { FollowUpBadge, FollowUpButton } from "./follow-up";

const tone: Record<RxStatus, string> = {
  draft: "bg-amber-50 text-amber-700",
  finalized: "bg-emerald-50 text-emerald-700",
  voided: "bg-red-50 text-red-700",
};

const label: Record<RxStatus, string> = { draft: "Draft", finalized: "Finalized", voided: "Voided" };

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

const head = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";

export function PrescriptionTable({ rows }: { rows: RxSummary[] }) {
  const router = useRouter();
  const serialStart = 1;
  const open = (row: RxSummary) => router.push(`${routes.rxWrite}/${row.id}`);

  return (
    <>
      <div className="hidden overflow-hidden rounded-xl bg-white ring-1 ring-gray-200 sm:block">
        <div className="overflow-x-auto">
          <table className="w-full border-collapse text-sm">
            <thead>
              <tr className="border-b border-gray-200 bg-gray-50">
                <th scope="col" className={cn(head, "w-14 whitespace-nowrap")}>
                  SL
                </th>
                <th scope="col" className={head}>
                  Prescription
                </th>
                <th scope="col" className={head}>
                  Patient
                </th>
                <th scope="col" className={head}>
                  Diagnosis
                </th>
                <th scope="col" className={head}>
                  Date
                </th>
                <th scope="col" className={head}>
                  Status
                </th>
                <th scope="col" className={head}>
                  Follow-up
                </th>
                <th scope="col" className="w-10" aria-hidden />
              </tr>
            </thead>
            <tbody>
              {rows.map((row, index) => (
                <tr
                  key={row.id}
                  onClick={() => open(row)}
                  className="cursor-pointer border-b border-gray-100 transition-colors last:border-0 hover:bg-blue-50/40"
                >
                  <td className="px-5 py-4 align-middle text-sm font-medium tabular-nums text-gray-400">
                    {serialStart + index}
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <p className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</p>
                    {row.chamberName ? <p className="text-xs text-gray-500">{row.chamberName}</p> : null}
                    {row.revision > 1 ? <p className="text-xs text-gray-500">Revision {row.revision}</p> : null}
                    <FollowUpBadge row={row} />
                  </td>
                  <td className="min-w-0 px-5 py-4 align-middle">
                    <p className="truncate text-sm font-medium text-gray-900">{row.patient.name}</p>
                    <p className="truncate text-xs text-gray-500">
                      {row.patient.code}
                      {row.patient.phone ? ` · ${row.patient.phone}` : ""}
                    </p>
                  </td>
                  <td className="max-w-[16rem] px-5 py-4 align-middle">
                    <span className="block truncate text-sm text-gray-700">
                      {row.diagnoses.length > 0 ? row.diagnoses.join(", ") : "-"}
                    </span>
                  </td>
                  <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-600">
                    {formatDate(row.date)}
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <span className={cn("inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium", tone[row.status])}>
                      {label[row.status]}
                    </span>
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <FollowUpButton row={row} />
                  </td>
                  <td className="pr-4 text-right text-gray-300">
                    <ChevronRight className="inline-block h-4 w-4" />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="flex flex-col gap-3 sm:hidden">
        {rows.map((row) => (
          <div
            key={row.id}
            role="button"
            tabIndex={0}
            onClick={() => open(row)}
            onKeyDown={(event) => {
              if (event.key === "Enter") open(row);
            }}
            className="cursor-pointer space-y-1.5 rounded-xl border border-gray-200 bg-white p-4 text-left shadow-sm"
          >
            <div className="flex items-center justify-between gap-2">
              <span className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</span>
              <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", tone[row.status])}>
                {label[row.status]}
              </span>
            </div>
            <FollowUpBadge row={row} />
            <p className="text-sm text-gray-800">{row.patient.name}</p>
            <p className="text-xs text-gray-500">
              {formatDate(row.date)}
              {row.diagnoses.length > 0 ? ` · ${row.diagnoses.join(", ")}` : ""}
            </p>
            <div onClick={(event) => event.stopPropagation()}>
              <FollowUpButton row={row} className="mt-1" />
            </div>
          </div>
        ))}
      </div>
    </>
  );
}
