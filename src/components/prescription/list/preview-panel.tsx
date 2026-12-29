import { AnimatePresence } from "framer-motion";
import { CalendarClock, LoaderCircle, PencilLine, Printer, X } from "lucide-react";
import { useEffect, useState } from "react";
import { createPortal } from "react-dom";
import { useRouter } from "next/navigation";
import { toast } from "sonner";
import { getRxPad, startFollowUp } from "@/actions/prescriptions";
import { CHAMBER_STORAGE_KEY } from "@/components/layout/account-menu";
import { PrescriptionPad } from "@/components/prescription/pad";
import { PadSheet } from "@/components/prescription/pad-sheet";
import { PdfActions } from "@/components/prescription/pdf-actions";
import { paperDims, withoutOwnPad } from "@/components/prescription/sheet";
import { buttonStyles } from "@/components/ui/button";
import { PanelLoading, PanelMessage, SidePanel } from "@/components/ui/side-panel";
import { routes } from "@/config/site";
import { useStoredState } from "@/lib/use-stored-state";
import { capitalize, cn, formatDay } from "@/lib/utils";
import type { RxPadData, RxStatus, RxSummary } from "@/types/prescription";

const tone: Record<RxStatus, string> = {
  draft: "bg-amber-50 text-amber-700",
  finalized: "bg-emerald-50 text-emerald-700",
  voided: "bg-red-50 text-red-700",
};

const dated = (value: string) => formatDay(value.slice(0, 10), { day: "numeric", month: "short", year: "numeric" });

const padOf = ({ document: doc, settings, chamber, doctor }: RxPadData) => ({
  doctor,
  chamber,
  layout: settings.layout,
  patient: doc.patient,
  date: doc.date,
  number: doc.number,
  reference: doc.ref,
  verifyUrl: doc.verifyUrl,
  content: doc.content,
});

function FinalizedActions({ row, data }: { row: RxSummary; data: RxPadData }) {
  const router = useRouter();
  const [starting, setStarting] = useState(false);
  const { document: doc, settings } = data;
  const paper = paperDims(settings.print);
  const pad = padOf(data);
  const secondary = buttonStyles({ variant: "secondary" });

  async function followUp() {
    if (row.followUpId) {
      router.push(routes.rxWriteShow(row.followUpId));
      return;
    }
    setStarting(true);
    const result = await startFollowUp(row.id);
    if (result.ok && result.data) router.push(routes.rxWriteShow(result.data));
    else {
      setStarting(false);
      toast.error(result.ok ? "Could not start the follow-up." : result.message);
    }
  }

  return (
    <>
      <button type="button" onClick={() => window.print()} className={buttonStyles()}>
        <Printer className="h-4 w-4" />
        Print
      </button>
      {doc.locked ? null : (
        <button type="button" onClick={() => router.push(routes.rxWriteShow(row.id))} className={secondary}>
          <PencilLine className="h-4 w-4" />
          Edit
        </button>
      )}
      <button type="button" onClick={followUp} disabled={starting} className={secondary}>
        {starting ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <CalendarClock className="h-4 w-4" />}
        {row.followUpId ? "Open follow-up" : "Write follow-up"}
      </button>
      <PdfActions name={[doc.number ?? "Prescription", doc.patient.name].join(" ")} paper={paper} buttonClass={secondary}>
        <PrescriptionPad {...pad} print={withoutOwnPad(settings.print)} />
      </PdfActions>
      {createPortal(
        <div className="rx-print-root hidden print:block">
          <style>{`@page { size: ${paper.width}mm ${paper.height}mm; margin: 0; }`}</style>
          <PrescriptionPad {...pad} print={settings.print} />
        </div>,
        document.body,
      )}
    </>
  );
}

function Panel({ row, onClose }: { row: RxSummary; onClose: () => void }) {
  const router = useRouter();
  const [storedChamber] = useStoredState<string>(CHAMBER_STORAGE_KEY, "");
  const [data, setData] = useState<RxPadData | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    let cancelled = false;
    getRxPad(row.id, storedChamber).then((result) => {
      if (cancelled) return;
      if (result.ok && result.data) setData(result.data);
      else setError(result.message || "Could not open this prescription.");
    });

    return () => {
      cancelled = true;
    };
  }, [row.id, storedChamber]);

  const status = data?.document.status ?? row.status;
  const patient = data?.document.patient ?? row.patient;

  return (
    <SidePanel label={`Prescription ${row.number ?? "draft"} of ${patient.name}`} onClose={onClose} width="sm:w-[min(65vw,60rem)] sm:min-w-[26rem]">
      <div className="flex items-start gap-3 border-b border-slate-100 px-6 py-4">
        <div className="min-w-0 flex-1">
          <h2 className="flex items-center gap-2 text-base font-semibold text-slate-900">
            <span className="truncate">{row.number ?? "Draft prescription"}</span>
            <span className={cn("rounded-full px-2 py-0.5 text-[11px] font-semibold", tone[status])}>{capitalize(status)}</span>
          </h2>
          <p className="mt-0.5 truncate text-sm font-medium text-slate-700">{patient.name}</p>
          <p className="text-sm text-slate-500">
            {[patient.age, capitalize(patient.gender), patient.phone].filter(Boolean).join(" · ")}
          </p>
          <p className="text-sm text-slate-500">
            {[dated(data?.document.date ?? row.date), data?.chamber?.name ?? row.chamberName].filter(Boolean).join(" · ")}
          </p>
        </div>
        <button
          type="button"
          onClick={onClose}
          aria-label="Close preview"
          className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200"
        >
          <X className="h-[18px] w-[18px]" />
        </button>
      </div>

      <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain bg-slate-100 p-4">
        {error ? (
          <PanelMessage>{error}</PanelMessage>
        ) : data ? (
          <PadSheet {...padOf(data)} print={data.settings.print} />
        ) : (
          <PanelLoading label="Loading prescription" />
        )}
      </div>

      {data && status === "finalized" ? (
        <div className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:justify-end border-t border-slate-200 px-6 py-4">
          <FinalizedActions row={row} data={data} />
        </div>
      ) : null}
      {data && status === "draft" ? (
        <div className="grid sm:flex sm:justify-end border-t border-slate-200 px-6 py-4">
          <button type="button" onClick={() => router.push(routes.rxWriteShow(row.id))} className={buttonStyles()}>
            <PencilLine className="h-4 w-4" />
            Continue writing
          </button>
        </div>
      ) : null}
    </SidePanel>
  );
}

/** Reads one prescription over the list, with print, follow-up, download and share. */
export function PreviewPanel({ row, onClose }: { row: RxSummary | null; onClose: () => void }) {
  if (typeof document === "undefined") return null;

  return createPortal(<AnimatePresence>{row ? <Panel key={row.id} row={row} onClose={onClose} /> : null}</AnimatePresence>, document.body);
}
