"use client";

import { AnimatePresence, motion } from "framer-motion";
import { ArrowLeft, ChevronRight, LoaderCircle, X } from "lucide-react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { getPatientProfile, getRxContent } from "@/actions/prescriptions";
import { FollowUpBadge } from "@/components/prescription/list/follow-up";
import { stepText } from "@/lib/prescription/content";
import { historyBlocks } from "@/lib/prescription/history";
import { cn, formatDay } from "@/lib/utils";
import type { RxContent, RxLayout, RxPatient, RxStatus, RxSummary } from "@/types/prescription";

interface HistoryPanelProps {
  patient: RxPatient;
  /** The prescription being written, which is left out of the list. */
  currentId: number;
  layout: RxLayout;
  onClose: () => void;
}

/** Finalized is the normal state, so only the others are marked. */
const badges: Partial<Record<RxStatus, { label: string; tone: string }>> = {
  draft: { label: "Draft", tone: "bg-amber-50 text-amber-700" },
  voided: { label: "Voided", tone: "bg-red-50 text-red-700" },
};

/** By the date on the prescription, which can differ from the order they were created in. */
const newestFirst = (rows: RxSummary[]) => [...rows].sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id);

const dated = (value: string) => formatDay(value.slice(0, 10), { day: "numeric", month: "short", year: "numeric" });

function StatusTag({ status }: { status: RxStatus }) {
  const badge = badges[status];

  return badge ? <span className={cn("rounded-full px-2 py-0.5 text-[11px] font-semibold", badge.tone)}>{badge.label}</span> : null;
}

function Message({ children }: { children: ReactNode }) {
  return <p className="px-6 py-12 text-center text-sm text-slate-500">{children}</p>;
}

function Loading({ label }: { label: string }) {
  return (
    <div role="status" className="flex justify-center py-12 text-slate-400">
      <LoaderCircle className="h-5 w-5 animate-spin" />
      <span className="sr-only">{label}</span>
    </div>
  );
}

function Block({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section>
      <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">{title}</h3>
      {children}
    </section>
  );
}

function Prescription({ row, layout }: { row: RxSummary; layout: RxLayout }) {
  const [content, setContent] = useState<RxContent | null>(null);
  const [error, setError] = useState("");

  useEffect(() => {
    let cancelled = false;
    getRxContent(row.id).then((result) => {
      if (cancelled) return;
      if (result.ok && result.data) setContent(result.data);
      else setError(result.message || "Could not open this prescription.");
    });

    return () => {
      cancelled = true;
    };
  }, [row.id]);

  if (error) return <Message>{error}</Message>;
  if (!content) return <Loading label="Loading prescription" />;

  const medicines = content.medicines.filter((medicine) => medicine.name.trim());
  const blocks = historyBlocks(content, layout, row.date);
  const [first, ...rest] = blocks[0]?.key === "diagnoses" ? blocks : [null, ...blocks];

  if (medicines.length === 0 && blocks.length === 0) return <Message>Nothing was written on this prescription.</Message>;

  const renderBlock = (block: (typeof blocks)[number]) => (
    <Block key={block.key} title={block.title}>
      <ul className="mt-1.5 space-y-1 text-sm text-slate-900">
        {block.lines.map((item, index) => (
          <li key={index} className="whitespace-pre-line break-words">
            {item.text}
            {item.detail ? <span className="text-slate-500"> · {item.detail}</span> : null}
          </li>
        ))}
      </ul>
    </Block>
  );

  return (
    <div className="space-y-5 px-6 py-5">
      {first ? renderBlock(first) : null}
      {medicines.length > 0 ? (
        <Block title="Medicines">
          <ol className="mt-1.5 space-y-2.5 text-sm">
            {medicines.map((medicine, index) => (
              <li key={index} className="flex gap-2">
                <span className="text-slate-400">{index + 1}.</span>
                <div className="min-w-0 break-words">
                  <p className="font-medium text-slate-900">
                    {medicine.name} {medicine.generic ? <span className="font-normal text-slate-500">({medicine.generic})</span> : null}
                  </p>
                  {medicine.steps.map(stepText).filter(Boolean).map((step, stepIndex) => (
                    <p key={stepIndex} className="text-slate-600">
                      {step}
                    </p>
                  ))}
                  {medicine.note ? <p className="italic text-slate-500">{medicine.note}</p> : null}
                </div>
              </li>
            ))}
          </ol>
        </Block>
      ) : null}
      {rest.map((block) => (block ? renderBlock(block) : null))}
    </div>
  );
}

function Panel({ patient, currentId, layout, onClose }: HistoryPanelProps) {
  const panel = useRef<HTMLElement>(null);
  const [rows, setRows] = useState<RxSummary[] | null>(null);
  const [error, setError] = useState("");
  const [selected, setSelected] = useState<RxSummary | null>(null);

  useEffect(() => {
    let cancelled = false;
    getPatientProfile(patient.id).then((result) => {
      if (cancelled) return;
      if (result.ok && result.data) setRows(newestFirst(result.data.prescriptions.filter((row) => row.id !== currentId)));
      else setError(result.message || "Could not load the history.");
    });

    return () => {
      cancelled = true;
    };
  }, [patient.id, currentId]);

  useEffect(() => {
    const opener = document.activeElement;
    panel.current?.focus();

    return () => {
      if (opener instanceof HTMLElement) opener.focus({ preventScroll: true });
    };
  }, []);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, [onClose]);

  return (
    <div className="fixed inset-0 z-[70] print:hidden">
      <motion.div
        className="absolute inset-0 bg-black/40"
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        exit={{ opacity: 0 }}
        transition={{ duration: 0.2 }}
        onClick={onClose}
      />
      <motion.aside
        ref={panel}
        tabIndex={-1}
        role="dialog"
        aria-modal="true"
        aria-label={`Prescription history of ${patient.name}`}
        className="absolute inset-y-0 right-0 flex w-full flex-col bg-white shadow-2xl outline-none sm:w-[30rem]"
        initial={{ x: "100%" }}
        animate={{ x: 0 }}
        exit={{ x: "100%" }}
        transition={{ duration: 0.28, ease: [0.16, 1, 0.3, 1] }}
      >
        <div className="flex items-center gap-3 border-b border-slate-100 px-6 py-4">
          {selected ? (
            <button
              type="button"
              onClick={() => setSelected(null)}
              aria-label="Back to all prescriptions"
              className="-ml-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
            >
              <ArrowLeft className="h-[18px] w-[18px]" />
            </button>
          ) : null}
          <div className="min-w-0 flex-1">
            <h2 className="flex items-center gap-2 text-base font-semibold text-slate-900">
              <span className="truncate">{selected ? dated(selected.date) : "Prescription history"}</span>
              {selected ? <StatusTag status={selected.status} /> : null}
            </h2>
            <p className="truncate text-sm text-slate-500">
              {[selected?.number, patient.name, selected?.chamberName].filter(Boolean).join(" · ")}
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close history"
            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200"
          >
            <X className="h-[18px] w-[18px]" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto overscroll-contain">
          {selected ? (
            <Prescription key={selected.id} row={selected} layout={layout} />
          ) : error ? (
            <Message>{error}</Message>
          ) : rows === null ? (
            <Loading label="Loading history" />
          ) : rows.length === 0 ? (
            <Message>No other prescriptions for {patient.name} yet.</Message>
          ) : (
            <ul className="divide-y divide-slate-100">
              {rows.map((row) => (
                <li key={row.id}>
                  <button
                    type="button"
                    onClick={() => setSelected(row)}
                    className="flex w-full items-center gap-3 px-6 py-3.5 text-left transition hover:bg-blue-50/40 focus-visible:bg-blue-50/60 focus-visible:outline-none"
                  >
                    <span className="min-w-0 flex-1">
                      <span className="flex items-center gap-2">
                        <span className="text-sm font-semibold text-slate-900">{dated(row.date)}</span>
                        {row.number ? <span className="text-xs text-slate-500">{row.number}</span> : null}
                        <StatusTag status={row.status} />
                      </span>
                      <span className="mt-0.5 block truncate text-sm text-slate-600">
                        {row.diagnoses.length > 0 ? row.diagnoses.join(", ") : "No diagnosis written"}
                      </span>
                      <FollowUpBadge row={row} />
                    </span>
                    <ChevronRight className="h-4 w-4 shrink-0 text-slate-400" />
                  </button>
                </li>
              ))}
            </ul>
          )}
        </div>
      </motion.aside>
    </div>
  );
}

/** A read-only look at the patient's other prescriptions, opened over the one being written. */
export function PatientHistoryPanel({ open, ...props }: HistoryPanelProps & { open: boolean }) {
  if (typeof document === "undefined") return null;

  return createPortal(<AnimatePresence>{open ? <Panel key="history" {...props} /> : null}</AnimatePresence>, document.body);
}
