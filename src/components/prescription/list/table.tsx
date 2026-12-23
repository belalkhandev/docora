"use client";

import { useCallback, useState } from "react";
import { Link, router } from "@inertiajs/react";
import { FileText } from "lucide-react";
import { deletePrescription } from "@/actions/prescriptions";
import { DeleteButton } from "@/components/prescription/delete-button";
import { buttonStyles } from "@/components/ui/button";
import { routes } from "@/config/site";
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

interface PrescriptionTableProps {
  rows: RxSummary[];
  showPatient?: boolean;
  onDeleted?: () => void;
}

export function PrescriptionTable({ rows, showPatient = true, onDeleted = () => router.reload() }: PrescriptionTableProps) {
  const serialStart = 1;
  const [viewing, setViewing] = useState<RxSummary | null>(null);
  const closeView = useCallback(() => setViewing(null), []);

  const viewButton = (row: RxSummary) => (
    <button
      type="button"
      aria-haspopup="dialog"
      aria-label={`View ${row.number ?? "draft"} for ${row.patient.name}`}
      title="View"
      onClick={() => setViewing(row)}
      className={buttonStyles({ variant: "secondary", size: "icon" })}
    >
      <FileText className="h-4 w-4" />
    </button>
  );

  const deleteButton = (row: RxSummary) => {
    const name = `${row.number ?? "The draft"} for ${row.patient.name}`;

    return (
      <DeleteButton
        iconOnly
        label={`Delete ${row.number ?? "draft"} for ${row.patient.name}`}
        title="Delete prescription"
        description={`${name} will no longer appear in any list, for you or for the patient. This cannot be undone from here.`}
        remove={() => deletePrescription(row.id)}
        onDeleted={onDeleted}
      />
    );
  };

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
                      <p className="truncate text-sm font-medium text-gray-900">
                        <Link href={routes.rxPatient(row.patient.id)}>{row.patient.name}</Link>
                      </p>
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
                  <td className="px-5 py-4 align-middle">
                    <div className="flex items-center gap-1">
                      {viewButton(row)}
                      {deleteButton(row)}
                    </div>
                  </td>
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
            {showPatient ? (
              <p className="text-sm text-gray-800">
                <Link href={routes.rxPatient(row.patient.id)}>{row.patient.name}</Link>
              </p>
            ) : null}
            <p className="text-xs text-gray-500">
              {formatDate(row.date)}
              {row.diagnoses.length > 0 ? ` · ${row.diagnoses.join(", ")}` : ""}
            </p>
            <div className="flex flex-wrap gap-2 pt-1">
              {viewButton(row)}
              <FollowUpButton row={row} />
              {deleteButton(row)}
            </div>
          </div>
        ))}
      </div>
    </>
  );
}
