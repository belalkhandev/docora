import { useState, useTransition, type FormEvent } from "react";
import { Link } from "@inertiajs/react";
import { FileText, LoaderCircle, Trash2, X } from "lucide-react";
import { addVitals, deleteVitals } from "@/actions/prescriptions";
import { SidePanel } from "@/components/ui/side-panel";
import { routes } from "@/config/site";
import { VITAL_FIELDS, emptyVitals, vitalUnit } from "@/lib/prescription/content";
import { toastAction } from "@/lib/toast";
import { cn, formatTime } from "@/lib/utils";
import type { ActionFailure } from "@/types/api";
import type { RxVitalKey, RxVitalRecord, RxVitals } from "@/types/prescription";
import { RxDialog, dialogCancel, dialogConfirm } from "./dialog";
import { VitalsFields } from "./editor/vitals-editor";

const head = "px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500";

const formatDate = (value: string) => value.slice(0, 10).split("-").reverse().join("-");
const reading = (vitals: RxVitals, key: RxVitalKey, unit: string) => (vitals[key] ? `${vitals[key]} ${vitalUnit(key, vitals, unit)}` : "");
const rowKey = (record: RxVitalRecord) => (record.id === null ? `rx-${record.prescription_id}` : `vital-${record.id}`);

function RecordAction({ record, onDelete }: { record: RxVitalRecord; onDelete: (record: RxVitalRecord) => void }) {
  if (record.prescription_id !== null) {
    return (
      <Link
        href={routes.rxWriteShow(record.prescription_id)}
        title="Written on a prescription"
        className="inline-flex items-center gap-1 whitespace-nowrap text-xs font-medium text-[#136AFB] hover:underline"
      >
        <FileText className="h-3.5 w-3.5" />
        Prescription
      </Link>
    );
  }

  return (
    <button
      type="button"
      onClick={() => onDelete(record)}
      aria-label={`Delete vital signs of ${formatDate(record.recorded_at)}`}
      title="Delete"
      className="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-400 transition-colors hover:bg-red-50 hover:text-red-600"
    >
      <Trash2 className="h-4 w-4" />
    </button>
  );
}

export function PatientVitals({ patientId, records }: { patientId: number; records: RxVitalRecord[] }) {
  const [deleting, setDeleting] = useState<RxVitalRecord | null>(null);
  const [isPending, startTransition] = useTransition();

  function remove() {
    const id = deleting?.id;
    if (!id) return;
    startTransition(async () => {
      const result = await toastAction(deleteVitals(patientId, id), "Deleting…");
      if (result.ok) setDeleting(null);
    });
  }

  return (
    <>
      <div className="hidden overflow-hidden rounded-xl bg-white ring-1 ring-gray-200 sm:block">
        <div className="overflow-x-auto">
          <table className="w-full border-collapse text-sm">
            <thead>
              <tr className="border-b border-gray-200 bg-gray-50">
                <th scope="col" className={head}>
                  Date
                </th>
                {VITAL_FIELDS.map((field) => (
                  <th key={field.key} scope="col" className={head}>
                    {field.label}
                  </th>
                ))}
                <th scope="col" className={head}>
                  <span className="sr-only">Source or action</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {records.map((record) => (
                <tr key={rowKey(record)} className="border-b border-gray-100 last:border-0">
                  <td className="whitespace-nowrap px-4 py-3.5 align-middle">
                    <p className="font-medium text-gray-900">{formatDate(record.recorded_at)}</p>
                    <p className="text-xs text-gray-500">{formatTime(record.recorded_at.slice(11, 16))}</p>
                  </td>
                  {VITAL_FIELDS.map((field) => (
                    <td key={field.key} className="whitespace-nowrap px-4 py-3.5 align-middle tabular-nums text-gray-900">
                      {record.vitals[field.key] ? (
                        <>
                          {record.vitals[field.key]} <span className="text-xs text-gray-500">{vitalUnit(field.key, record.vitals, field.unit)}</span>
                        </>
                      ) : (
                        <span className="text-gray-400">-</span>
                      )}
                    </td>
                  ))}
                  <td className="px-4 py-2 text-right align-middle">
                    <RecordAction record={record} onDelete={setDeleting} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>

      <div className="flex flex-col gap-3 sm:hidden">
        {records.map((record) => (
          <div key={rowKey(record)} className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div className="flex items-center justify-between gap-2">
              <p className="text-sm font-semibold text-gray-900">
                {formatDate(record.recorded_at)}, {formatTime(record.recorded_at.slice(11, 16))}
              </p>
              <RecordAction record={record} onDelete={setDeleting} />
            </div>
            <dl className="mt-2 grid grid-cols-2 gap-x-4 gap-y-2">
              {VITAL_FIELDS.filter((field) => record.vitals[field.key]).map((field) => (
                <div key={field.key}>
                  <dt className="text-xs text-gray-500">{field.label}</dt>
                  <dd className="text-sm font-medium tabular-nums text-gray-900">{reading(record.vitals, field.key, field.unit)}</dd>
                </div>
              ))}
            </dl>
          </div>
        ))}
      </div>

      <RxDialog
        open={deleting !== null}
        onClose={() => setDeleting(null)}
        title="Delete vital signs"
        description={
          deleting
            ? `The vital signs of ${formatDate(deleting.recorded_at)} will be deleted.${deleting.vitals.weight || deleting.vitals.height ? " The weight and height on the profile stay as they are. Use Edit patient to correct them." : ""}`
            : undefined
        }
      >
        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={() => setDeleting(null)} disabled={isPending} className={dialogCancel}>
            Cancel
          </button>
          <button type="button" onClick={remove} disabled={isPending} className={cn(dialogConfirm, "bg-[#dc2626] hover:bg-[#b91c1c]")}>
            Delete
          </button>
        </div>
      </RxDialog>
    </>
  );
}

export function VitalsPanel({ patientId, patientName, onClose, onSaved }: { patientId: number; patientName: string; onClose: () => void; onSaved: () => void }) {
  const [vitals, setVitals] = useState<RxVitals>(emptyVitals);
  const [failure, setFailure] = useState<ActionFailure | null>(null);
  const [busy, setBusy] = useState(false);
  const filled = VITAL_FIELDS.some((field) => vitals[field.key].trim());

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    try {
      const result = await toastAction(addVitals(patientId, vitals), "Saving vital signs…");
      if (result.ok) onSaved();
      else setFailure(result);
    } finally {
      setBusy(false);
    }
  }

  return (
    <SidePanel label="Add vital signs" onClose={onClose} width="sm:w-[28rem]">
      <div className="flex items-start gap-3 border-b border-gray-100 px-5 py-4">
        <div className="min-w-0 flex-1">
          <h2 className="text-lg font-semibold text-gray-900">Add vital signs</h2>
          <p className="mt-0.5 text-sm text-gray-500">For {patientName}. Fill in only what you measured.</p>
        </div>
        <button
          type="button"
          onClick={onClose}
          aria-label="Close"
          className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200"
        >
          <X className="h-[18px] w-[18px]" />
        </button>
      </div>
      <form onSubmit={save} noValidate className="flex min-h-0 flex-1 flex-col">
        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-5">
          <VitalsFields vitals={vitals} onChange={setVitals} />
          {failure ? (
            <ul role="alert" className="mt-4 space-y-1 text-xs text-red-600">
              {(Object.values(failure.fieldErrors).length > 0 ? Object.values(failure.fieldErrors) : [failure.message]).map((message) => (
                <li key={message}>{message}</li>
              ))}
            </ul>
          ) : null}
        </div>
        <div className="flex gap-2 border-t border-gray-200 px-5 py-4">
          <button type="submit" disabled={busy || !filled} className={cn(dialogConfirm, "flex-1 justify-center")}>
            {busy ? <LoaderCircle className="h-4 w-4 animate-spin" /> : null}
            Save vital signs
          </button>
          <button type="button" onClick={onClose} disabled={busy} className={dialogCancel}>
            Cancel
          </button>
        </div>
      </form>
    </SidePanel>
  );
}
