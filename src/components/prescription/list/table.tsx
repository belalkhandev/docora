"use client";

import { useCallback, useState } from "react";
import { Eye } from "lucide-react";
import { buttonStyles } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import type { RxStatus, RxSummary } from "@/types/prescription";
import { FollowUpBadge, FollowUpButton } from "./follow-up";
import { PreviewPanel } from "./preview-panel";

export const rxStatusTone: Record<RxStatus, string> = {
  draft: "bg-amber-50 text-amber-700",
  finalized: "bg-emerald-50 text-emerald-700",
  voided: "bg-red-50 text-red-700",
};

export const rxStatusLabel: Record<RxStatus, string> = { draft: "Draft", finalized: "Finalized", voided: "Voided" };

function formatDate(value: string) {
  const [year, month, day] = value.slice(0, 10).split("-");
  return `${day}-${month}-${year}`;
}

const head = "px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";

export function PrescriptionTable({ rows, showPatient = true }: { rows: RxSummary[]; showPatient?: boolean }) {
  const serialStart = 1;
  const [viewing, setViewing] = useState<RxSummary | null>(null);
  const closeView = useCallback(() => setViewing(null), []);

  const viewButton = (row: RxSummary) => (
    <button
      type="button"
      aria-haspopup="dialog"
      aria-label={`View ${row.number ?? "draft"} for ${row.patient.name}`}
      onClick={() => setViewing(row)}
      className={buttonStyles({ variant: "secondary", size: "sm" })}
    >
      <Eye className="h-3.5 w-3.5" />
      View
    </button>
  );

  return (
    <>
      <PreviewPanel row={viewing} onClose={closeView} />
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
                {showPatient ? (
                  <th scope="col" className={head}>
                    Patient
                  </th>
                ) : null}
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
                <th scope="col" className={head}>
                  Action
                </th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row, index) => (
                <tr key={row.id} className="border-b border-gray-100 last:border-0">
                  <td className="px-5 py-4 align-middle text-sm font-medium tabular-nums text-gray-400">
                    {serialStart + index}
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <p className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</p>
                    {row.chamberName ? <p className="text-xs text-gray-500">{row.chamberName}</p> : null}
                    {row.revision > 1 ? <p className="text-xs text-gray-500">Revision {row.revision}</p> : null}
                    <FollowUpBadge row={row} />
                  </td>
                  {showPatient ? (
                    <td className="min-w-0 px-5 py-4 align-middle">
                      <p className="truncate text-sm font-medium text-gray-900">{row.patient.name}</p>
                      <p className="truncate text-xs text-gray-500">
                        {row.patient.code}
                        {row.patient.phone ? ` · ${row.patient.phone}` : ""}
                      </p>
                    </td>
                  ) : null}
                  <td className="max-w-[16rem] px-5 py-4 align-middle">
                    <span className="block truncate text-sm text-gray-700">
                      {row.diagnoses.length > 0 ? row.diagnoses.join(", ") : "-"}
                    </span>
                  </td>
                  <td className="whitespace-nowrap px-5 py-4 align-middle text-sm text-gray-600">
                    {formatDate(row.date)}
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <span className={cn("inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium", rxStatusTone[row.status])}>
                      {rxStatusLabel[row.status]}
                    </span>
                  </td>
                  <td className="px-5 py-4 align-middle">
                    <FollowUpButton row={row} />
                  </td>
                  <td className="px-5 py-4 align-middle">{viewButton(row)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="flex flex-col gap-3 sm:hidden">
        {rows.map((row) => (
          <div key={row.id} className="space-y-1.5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div className="flex items-center justify-between gap-2">
              <span className="text-sm font-semibold text-gray-900">{row.number ?? "Draft"}</span>
              <span className={cn("rounded-full px-2.5 py-0.5 text-xs font-medium", rxStatusTone[row.status])}>
                {rxStatusLabel[row.status]}
              </span>
            </div>
            <FollowUpBadge row={row} />
            {showPatient ? <p className="text-sm text-gray-800">{row.patient.name}</p> : null}
            <p className="text-xs text-gray-500">
              {formatDate(row.date)}
              {row.diagnoses.length > 0 ? ` · ${row.diagnoses.join(", ")}` : ""}
            </p>
            <div className="flex flex-wrap gap-2 pt-1">
              {viewButton(row)}
              <FollowUpButton row={row} />
            </div>
          </div>
        ))}
      </div>
    </>
  );
}
