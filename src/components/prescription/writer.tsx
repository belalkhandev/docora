"use client";

import { useCallback, useEffect, useMemo, useRef, useState, useSyncExternalStore, useTransition, type ReactNode } from "react";
import { createPortal } from "react-dom";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { router as inertia } from "@inertiajs/react";
import {
  AlertOctagon,
  AlertTriangle,
  ArrowRight,
  CalendarPlus,
  CheckCircle2,
  CloudOff,
  Eye,
  LoaderCircle,
  Lock,
  Plus,
  Redo2,
  RefreshCw,
  Search,
  Trash2,
  Undo2,
} from "lucide-react";
import { toast } from "sonner";
import { buttonStyles } from "@/components/ui/button";
import {
  checkRxSafety,
  finalizeRx,
  getRx,
  saveRxDraft,
  saveRxTemplate,
  startFollowUp,
  startFromAppointment,
} from "@/actions/prescriptions";
import { callPatient } from "@/actions/queue";
import { RX_STEP_TRACKS, RxStepLine } from "@/components/prescription/step-line";
import { CHAMBER_STORAGE_KEY } from "@/components/layout/account-menu";
import { PageHeader } from "@/components/layout/page-header";
import { routes } from "@/config/site";
import { withKnownAllergies } from "@/lib/prescription/allergies";
import { ageYearsOf } from "@/lib/prescription/body-metrics";
import {
  bodyMetricLines,
  breastExamLines,
  contentItemCount,
  completeContent,
  emptyContent,
  followUpText,
  gynaeExamLines,
  gynaeHistoryLines,
  historyGroups,
  mergeTemplate,
  replaceWithTemplate,
  stepText,
  vitalLines,
} from "@/lib/prescription/content";
import {
  contentForSave,
  customItemParts,
  customItems,
  customKeysOf,
  customOptions,
  normalizeContent,
} from "@/lib/prescription/custom-sections";
import { matchesTemplate, sortTemplates, templateGroupNames } from "@/lib/prescription/templates";
import { TEMPLATE_PATIENT } from "@/lib/prescription/template-patient";
import { setResumePath, takePendingTemplate } from "@/lib/prescription/resume";
import { formatAge } from "@/lib/patient";
import { toastAction } from "@/lib/toast";
import { useStoredState } from "@/lib/use-stored-state";
import { cn, formatDay, formatTime, toISODate } from "@/lib/utils";
import type { Appointment } from "@/types/appointment";
import type { Chamber } from "@/types/doctor";
import type {
  RxAlert,
  RxContent,
  RxDocument,
  RxListKey,
  RxMedicine,
  RxMedicineMeta,
  RxMedicineOptions,
  RxFindings,
  RxSectionKey,
  RxSettings,
  RxTemplate,
} from "@/types/prescription";
import { RxDialog, dialogConfirm } from "./dialog";
import {
  AdvicePanel,
  ComplaintsPanel,
  DiagnosisPanel,
  ExaminationPanel,
  FollowUpPanel,
  HistoryPanel,
  InvestigationPanel,
} from "./editor/list-panels";
import { ReferredPanel, SpecialNotePanel } from "./editor/referral-panels";
import { genericStyle, medicineMarker, medicineName, medicineOptions } from "@/lib/prescription/medicine-options";
import { PrescriptionSettingsMenu, QuickToggle } from "./settings-menu";
import { CustomPanel } from "./editor/custom-panel";
import { MedicinePanel } from "./editor/medicine-panel";
import { FloatingPanel, useOutside, type FocusRequest } from "./editor/ui";
import { TemplateDialog } from "./template-dialog";
import { PrescriptionPad } from "./pad";
import { PatientHistoryPanel } from "./history-panel";
import { PatientModal } from "./patient-modal";
import { PATIENT_SEARCH_ID, PatientPicker } from "./patient-picker";
import { AppointmentModal } from "@/components/dashboard/appointment-modal";
import { followUpForPatient } from "@/lib/appointments/follow-up";
import { inQueueOrder, nextWaiting } from "@/lib/appointments/next";
import { visitTypeLabel } from "@/types/appointment";
import { SerialPicker, type PatientSerial } from "./serial-picker";
import { PdfActions } from "./pdf-actions";
import {
  BulletRow,
  PatientBar,
  RxGlyph,
  ScreenColumns,
  ScreenFooter,
  ScreenHeader,
  SectionBlock,
  SectionTitle,
  offsetFor,
  type PlacedSection,
} from "./screen";
import type { SheetDoctor } from "./sheet";
import { paperDims } from "./sheet";
import { formatPadDate, type PadContext } from "./cells";

interface WriterProps {
  doctor: SheetDoctor;
  chambers: Chamber[];
  settings: RxSettings;
  templates: RxTemplate[];
  appointments: Appointment[];
  document: RxDocument | null;
  packs: string[];
  findings: RxFindings;
  templateMode?: boolean;
}

type SaveState = "idle" | "saving" | "saved" | "error" | "conflict";

const primaryButton =
  "inline-flex h-9 items-center justify-center gap-2 rounded-md bg-[#136AFB] px-4 text-sm font-medium text-white hover:bg-[#0f57d1] disabled:opacity-40 sm:px-6";
const outlineButton =
  "inline-flex h-9 items-center justify-center rounded-md border border-[#136AFB] bg-white px-4 text-sm font-medium text-[#136AFB] hover:bg-blue-50 disabled:opacity-40 sm:px-6";
/** Keeps the bottom bar on one row on a small laptop, and on two on a tablet. */
const compact = "sm:max-2xl:px-4";
const barLink =
  "text-sm text-slate-600 underline-offset-4 hover:text-[#136AFB] hover:underline disabled:pointer-events-none disabled:opacity-40";
/** Download, Share, Preview and Follow-up: square icon buttons, as tall as Save and with a quieter border. */
const barIcon =
  "flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white text-slate-600 transition hover:border-[#136AFB] hover:bg-blue-50 hover:text-[#136AFB] disabled:pointer-events-none disabled:opacity-40";

const reviewedAlerts = new Map<number, string[]>();

/** Shows the spinner over the label, so the button keeps its size and the ones beside it do not move. */
function BusyLabel({ busy, children }: { busy: boolean; children: ReactNode }) {
  return (
    <span className="relative inline-flex min-w-0 items-center gap-2">
      <span className={cn("inline-flex min-w-0 items-center gap-2", busy && "opacity-0")}>{children}</span>
      {busy ? <LoaderCircle className="absolute inset-0 m-auto h-4 w-4 animate-spin" aria-hidden /> : null}
    </span>
  );
}

function BottomBar({ children }: { children: ReactNode }) {
  const mounted = useSyncExternalStore(
    () => () => undefined,
    () => true,
    () => false,
  );
  if (!mounted) return null;

  return createPortal(
    <div className="panel-bottom-bar fixed bottom-0 right-0 z-40 flex flex-col gap-2 border-t border-slate-200 bg-white px-4 py-2 shadow-[0_-1px_4px_rgba(0,0,0,0.08)] transition-[left] duration-200 ease-in-out sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:px-6 print:hidden">
      {children}
    </div>,
    document.body,
  );
}

function TemplateSearch({
  templates,
  canApply,
  hasContent,
  onApply,
  onBlocked,
  className,
}: {
  templates: RxTemplate[];
  canApply: boolean;
  hasContent: boolean;
  onApply: (template: RxTemplate, mode: "merge" | "replace") => void;
  onBlocked?: () => void;
  className?: string;
}) {
  const [query, setQuery] = useState("");
  const [open, setOpen] = useState(false);
  const [picked, setPicked] = useState<RxTemplate | null>(null);
  const box = useRef<HTMLDivElement>(null);
  const close = useCallback(() => {
    setOpen(false);
    setPicked(null);
  }, []);
  useOutside(box, close, open);

  const term = query.trim().toLowerCase();
  const items = sortTemplates(templates.filter((template) => matchesTemplate(template, term)));
  const count = items.length;

  return (
    <div ref={box} className={cn("relative w-64 min-w-0 shrink-[999] sm:min-w-36 lg:w-[22rem]", className)}>
      <Search className="pointer-events-none absolute left-3 top-1/2 h-[15px] w-[15px] -translate-y-1/2 text-slate-500" />
      <input
        value={query}
        onFocus={() => {
          if (onBlocked) return onBlocked();
          setOpen(true);
        }}
        onClick={() => {
          onBlocked?.();
        }}
        onChange={(event) => {
          setQuery(event.target.value);
          setOpen(true);
        }}
        placeholder="Search prescription templates"
        aria-label="Search prescription templates"
        className="h-9 w-full rounded-md border border-slate-300 bg-white pl-9 pr-3 text-sm text-slate-700 placeholder:text-slate-500 focus:border-[#136AFB] focus:outline-none"
      />
      {open ? (
        <div className="absolute z-50 mt-1 max-h-80 w-full overflow-y-auto rounded-lg bg-white shadow-lg ring-1 ring-slate-200">
          {items.map((template) => (
            <div
              key={template.id}
              className={cn(
                "flex items-center gap-3 border-b border-slate-100 px-4 py-2.5 last:border-0",
                picked?.id === template.id ? "bg-slate-50" : "hover:bg-slate-50",
              )}
            >
              <button
                type="button"
                disabled={!canApply}
                onClick={() => {
                  if (hasContent) {
                    setPicked(template);
                    return;
                  }

                  onApply(template, "replace");
                  setQuery("");
                  close();
                }}
                className="flex min-w-0 flex-1 items-baseline gap-2 text-left disabled:cursor-not-allowed"
              >
                <span className="truncate text-sm font-medium text-slate-900">{template.name}</span>
                {template.group?.trim() ? (
                  <span className="shrink-0 truncate text-xs text-slate-400">{template.group.trim()}</span>
                ) : null}
              </button>
              {picked?.id === template.id ? (
                <span className="flex gap-1.5">
                  <button
                    type="button"
                    disabled={!canApply}
                    onClick={() => {
                      onApply(template, "merge");
                      close();
                    }}
                    className="rounded-md bg-[#136AFB] px-3 py-1 text-xs font-semibold text-white disabled:opacity-40"
                  >
                    Merge
                  </button>
                  <button
                    type="button"
                    disabled={!canApply}
                    onClick={() => {
                      onApply(template, "replace");
                      close();
                    }}
                    className="rounded-md border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-40"
                  >
                    Replace
                  </button>
                </span>
              ) : null}
            </div>
          ))}
          {count === 0 ? (
            <p className="px-4 py-6 text-center text-sm text-slate-500">No template found</p>
          ) : null}
          <Link
            href={routes.rxTemplates}
            className="sticky bottom-0 flex items-center justify-between border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-sm font-medium text-[#136AFB] hover:bg-blue-50"
          >
            All templates
            <ArrowRight className="h-4 w-4" />
          </Link>
        </div>
      ) : null}
    </div>
  );
}

function HeaderActions({
  showNew,
  serials,
  onStartSerial,
  settings,
}: {
  showNew: boolean;
  serials: PatientSerial[];
  onStartSerial: (id: number) => void;
  settings: ReactNode;
}) {
  return (
    <div className="flex items-center gap-2">
      <SerialPicker serials={serials} onPick={onStartSerial} />
      {showNew ? (
        <Link
          href={routes.rxWriteNew}
          className="inline-flex h-9 shrink-0 items-center gap-2 rounded-md bg-[#136AFB] px-2.5 text-sm font-semibold text-white hover:bg-[#0f57d1] xl:px-4"
          title="New Prescription"
        >
          <Plus className="h-4 w-4 xl:hidden" aria-hidden />
          <span className="max-xl:sr-only">New Prescription</span>
        </Link>
      ) : (
        <button
          type="button"
          disabled
          className="inline-flex h-9 shrink-0 cursor-not-allowed items-center gap-2 rounded-md bg-[#136AFB] px-2.5 text-sm font-semibold text-white opacity-50 xl:px-4"
          title="New Prescription"
        >
          <Plus className="h-4 w-4 xl:hidden" aria-hidden />
          <span className="max-xl:sr-only">New Prescription</span>
        </button>
      )}
      {settings}
    </div>
  );
}

function EmptySection({ section, onClick }: { section: PlacedSection; onClick: () => void }) {
  if (section.key === "medicines") {
    return (
      <div className="mb-4 min-h-[250px]">
        <button
          type="button"
          onClick={onClick}
          aria-label="Add medicine"
          className="relative flex h-[46px] w-[60px] items-center rounded p-2 focus:bg-slate-200"
        >
          <RxGlyph />
        </button>
      </div>
    );
  }

  return (
    <SectionBlock>
      <SectionTitle title={section.title} hint={section.printed ? undefined : "Not printed"} onClick={onClick} />
    </SectionBlock>
  );
}

function MedicineReadRow({
  medicine,
  index,
  options,
  onClick,
  onDelete,
}: {
  medicine: RxMedicine;
  index: number;
  options: RxMedicineOptions;
  onClick?: () => void;
  onDelete?: () => void;
}) {
  const steps = medicine.steps.filter((step) => stepText(step));

  return (
    <div className="col-span-full grid grid-cols-subgrid items-start py-2.5 pl-2 pr-3">
      <div
        className={cn("col-span-4 grid grid-cols-subgrid content-start", onClick && "cursor-pointer")}
        onClick={onClick}
      >
        <div className="col-span-full">
          <h6 className="inline text-base font-bold text-slate-800">
            {options.bullet === "none" ? "" : `${medicineMarker(options.bullet, index)} `}
            {medicineName(medicine, options.showForm)}
          </h6>
          {options.showGeneric && medicine.generic ? (
            <span className="ml-1.5 text-xs text-slate-500" style={genericStyle(options, "#64748b", "pt", 1.2)}>
              {medicine.generic}
            </span>
          ) : null}
        </div>
        {steps.map((step, stepIndex) => (
          <RxStepLine key={stepIndex} step={step} className="text-sm font-light text-slate-800" />
        ))}
        {steps.length === 0 ? <p className="col-span-full text-sm text-amber-600">Dose not set</p> : null}
        {medicine.note ? (
          <p className="col-span-full mt-1.5 rounded-md border border-dashed border-yellow-50 bg-gray-100 px-1.5 text-sm text-slate-800">
            {medicine.note}
          </p>
        ) : null}
      </div>
      {onDelete ? (
        <button
          type="button"
          onClick={onDelete}
          aria-label={`Remove medicine ${index + 1}`}
          className="col-start-5 p-1.5"
        >
          <Trash2 className="h-5 w-5 text-red-600" strokeWidth={1.6} />
        </button>
      ) : null}
    </div>
  );
}

function SafetyCard({
  alerts,
  acknowledged,
  onAcknowledge,
}: {
  alerts: RxAlert[];
  acknowledged: boolean;
  onAcknowledge: (value: boolean) => void;
}) {
  if (alerts.length === 0) return null;

  return (
    <div className="rounded-2xl bg-white p-4 ring-1 ring-gray-100" role="alert">
      <h3 className="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-800">Safety checks</h3>
      <div className="space-y-2">
        {alerts.map((alert) => (
          <div
            key={alert.id}
            className={cn(
              "flex flex-wrap items-center gap-2 rounded-sm p-2.5 text-sm ring-1",
              acknowledged
                ? "bg-gray-50 text-gray-600 ring-gray-100"
                : "bg-red-50 text-red-800 ring-red-100",
            )}
          >
            {acknowledged ? <CheckCircle2 className="h-[15px] w-[15px]" /> : <AlertOctagon className="h-[15px] w-[15px]" />}
            <span className="min-w-0 flex-1">{alert.message}</span>
          </div>
        ))}
      </div>
      <label className="mt-3 flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
        <input
          type="checkbox"
          checked={acknowledged}
          onChange={(event) => onAcknowledge(event.target.checked)}
          className="h-4 w-4 rounded accent-[#136AFB]"
        />
        I have reviewed these alerts
      </label>
    </div>
  );
}

function AllergyBanner({ allergies, onOpen }: { allergies: RxContent["history"]["allergies"]; onOpen?: () => void }) {
  if (allergies.length === 0) return null;

  return (
    <div className="rounded-2xl bg-red-50 p-3 ring-1 ring-red-100">
      <div className="flex items-center gap-2 text-sm font-semibold text-red-800">
        <AlertTriangle className="h-4 w-4" />
        Allergy
        {onOpen ? (
          <button type="button" onClick={onOpen} className="ml-auto text-xs font-normal underline">
            Review history
          </button>
        ) : null}
      </div>
      <div className="mt-2 flex flex-wrap gap-1.5">
        {allergies.map((allergy) => (
          <span
            key={allergy.text}
            className="inline-flex items-center gap-1.5 rounded-sm bg-white px-2 py-1 text-xs text-red-800 ring-1 ring-red-100"
          >
            <span className="font-medium">{allergy.text}</span>
            {allergy.note ? <span className="text-red-600">{allergy.note}</span> : null}
          </span>
        ))}
      </div>
    </div>
  );
}

export function PrescriptionWriter({
  doctor,
  chambers,
  settings,
  templates,
  appointments,
  document: initial,
  packs,
  findings,
  templateMode = false,
}: WriterProps) {
  const router = useRouter();
  const [storedChamber] = useStoredState<string>(CHAMBER_STORAGE_KEY, "");
  const [doc, setDoc] = useState(initial);
  const [content, setContent] = useState<RxContent>(() => (initial ? normalizeContent(completeContent(initial.content)) : emptyContent()));
  const [open, setOpen] = useState<RxSectionKey | null>(null);
  const [doseMeta, setDoseMeta] = useState<Record<string, RxMedicineMeta>>({});
  const [focusRequest, setFocusRequest] = useState<FocusRequest | null>(null);
  const [saveState, setSaveState] = useState<SaveState>("idle");
  const [alerts, setAlerts] = useState<RxAlert[]>([]);
  const [reviewed, setReviewed] = useState<string[]>(() => (initial && reviewedAlerts.get(initial.id)) || []);
  const [booking, setBooking] = useState(false);
  const [errors, setErrors] = useState<string[] | null>(null);
  const [hideChrome, setHideChrome] = useState(false);
  const [notice, setNotice] = useState("");
  const [dialog, setDialog] = useState<"template" | null>(null);
  const [editingPatient, setEditingPatient] = useState(false);
  const [showingHistory, setShowingHistory] = useState(false);
  const closeHistory = useCallback(() => setShowingHistory(false), []);
  const [dialogError, setDialogError] = useState<string>();
  const [isPending, startTransition] = useTransition();
  const [clicked, setClicked] = useState<"save" | "print" | "next" | null>(null);
  useEffect(() => {
    if (!isPending) setClicked(null);
  }, [isPending]);
  const dirty = useRef(false);
  const revision = useRef(0);
  const lock = useRef(initial?.lockVersion ?? 0);
  const queue = useRef<Promise<unknown>>(Promise.resolve());
  const { layout, print, presets } = settings;
  const paper = paperDims(print);
  const locked = !templateMode && !!doc?.locked;
  const editable = templateMode || doc?.status === "draft" || (doc?.status === "finalized" && !locked);
  const patient = doc?.patient ?? (templateMode ? TEMPLATE_PATIENT : null);
  const visiblePacks = patient && !templateMode && patient.gender === "male" ? packs.filter((pack) => pack !== "gynecology") : packs;
  const date = doc?.date ?? new Date().toISOString().slice(0, 10);

  useEffect(() => {
    setDoseMeta({});
  }, [doc?.id]);
  const defaultChamber =
    chambers.find((item) => String(item.id) === storedChamber)?.id ?? chambers[0]?.id ?? null;
  const chamberId = doc?.chamberId ?? defaultChamber;
  const chamber = chambers.find((item) => item.id === chamberId) ?? null;
  const padContext: PadContext = { doctor, chamber, number: doc?.number ?? null, reference: doc?.ref ?? null, verifyUrl: doc?.verifyUrl ?? null, dated: formatPadDate(date) };
  const waiting = appointments
    .filter(
      (appointment) =>
        appointment.status === "confirmed" &&
        appointment.serial !== null &&
        !(doc?.status === "finalized" && doc.appointmentId === appointment.id),
    )
    .sort(inQueueOrder);
  const ownAppointment = appointments.find((appointment) => appointment.id === doc?.appointmentId) ?? null;
  const next = doc?.status === "finalized" ? nextWaiting(waiting, chamberId, ownAppointment) : null;
  const serials: PatientSerial[] = waiting.map((appointment) => ({
    id: appointment.id,
    serial: appointment.serialLabel ?? 0,
    visit: visitTypeLabel[appointment.visitType],
    name: appointment.patientName,
    time: appointment.expectedTime ? formatTime(appointment.expectedTime) : "",
    age: formatAge({
      years: appointment.patientAge,
      months: appointment.patientAgeMonths,
      days: appointment.patientAgeDays,
    }),
    gender: appointment.patientGender,
    phone: appointment.patientPhone,
    reason: appointment.reason,
    status: appointment.status,
  }));
  const env = { presets };
  const { medicines } = content;
  const writtenAllergies = content.history.allergies;
  const patientAllergies = (doc?.patient.allergies ?? []).join("\n");
  const allergies = useMemo(() => withKnownAllergies(writtenAllergies, patientAllergies.split("\n")), [writtenAllergies, patientAllergies]);

  const contentRef = useRef(content);
  const past = useRef<RxContent[]>([]);
  const future = useRef<RxContent[]>([]);
  const lastStep = useRef(0);
  const [steps, setSteps] = useState({ undo: false, redo: false });

  const apply = useCallback((next: RxContent) => {
    contentRef.current = next;
    dirty.current = true;
    revision.current += 1;
    setContent(next);
  }, []);

  const change = useCallback(
    (next: (current: RxContent) => RxContent, checkpoint = false) => {
      const current = contentRef.current;
      const updated = next(current);
      if (updated === current) return;

      const now = Date.now();
      if (checkpoint || past.current.length === 0 || now - lastStep.current > 700) {
        past.current.push(current);
        if (past.current.length > 100) past.current.shift();
      }
      lastStep.current = checkpoint ? 0 : now;
      future.current = [];
      apply(updated);
      setSteps({ undo: true, redo: false });
    },
    [apply],
  );

  const undo = useCallback(() => {
    const previous = past.current.pop();
    if (!previous) return;
    future.current.push(contentRef.current);
    lastStep.current = 0;
    apply(previous);
    setSteps({ undo: past.current.length > 0, redo: true });
  }, [apply]);

  const redo = useCallback(() => {
    const following = future.current.pop();
    if (!following) return;
    past.current.push(contentRef.current);
    lastStep.current = 0;
    apply(following);
    setSteps({ undo: true, redo: future.current.length > 0 });
  }, [apply]);

  const enqueue = useCallback(<T,>(task: () => Promise<T>): Promise<T> => {
    const run = queue.current.then(task);
    queue.current = run.catch(() => undefined);
    return run;
  }, []);

  const adopt = useCallback((latest: RxDocument) => {
    const next = normalizeContent(completeContent(latest.content));
    lock.current = latest.lockVersion;
    dirty.current = false;
    revision.current += 1;
    contentRef.current = next;
    setDoc(latest);
    setContent(next);
  }, []);

  const refused = useCallback(
    async (id: number, message: string) => {
      const latest = await getRx(id);
      if (latest.ok && latest.data && (latest.data.locked || latest.data.status === "voided")) {
        adopt(latest.data);
        setSaveState("idle");
        toast.error(message);
        return;
      }
      setSaveState("conflict");
    },
    [adopt],
  );

  const flush = useCallback(
    () =>
      enqueue(async () => {
        if (!doc || !dirty.current) return;
        const sent = revision.current;
        setSaveState("saving");
        const result = await saveRxDraft(doc.id, {
          content: contentForSave(contentRef.current, layout),
          chamberId,
          date: doc.date,
          lockVersion: lock.current,
        });

        if (result.ok && result.data) {
          lock.current = result.data.lockVersion;
          if (revision.current === sent) dirty.current = false;
          setSaveState("saved");
        } else if (!result.ok && result.status === 409) {
          await refused(doc.id, result.message);
        } else {
          setSaveState("error");
        }
      }),
    [doc, chamberId, layout, enqueue, refused],
  );

  function resolveConflict(keep: "mine" | "latest") {
    if (!doc) return;
    startTransition(async () => {
      const latest = await getRx(doc.id);
      if (!latest.ok || !latest.data) {
        toast.error(latest.message);
        return;
      }
      if (keep === "latest") {
        past.current.push(contentRef.current);
        future.current = [];
        setSteps({ undo: true, redo: false });
        adopt(latest.data);
        setSaveState("idle");
        return;
      }
      lock.current = latest.data.lockVersion;
      dirty.current = true;
      if (latest.data.status === "draft") await flush();
      else setSaveState("idle");
    });
  }

  const openedId = initial && !templateMode ? initial.id : null;

  useEffect(() => {
    if (openedId === null) return;
    void enqueue(async () => {
      const latest = await getRx(openedId);
      if (latest.ok && latest.data && !dirty.current && latest.data.lockVersion > lock.current) adopt(latest.data);
    });
  }, [openedId, enqueue, adopt]);

  useEffect(() => {
    if (templateMode || !doc) return;
    setResumePath(doc.status === "draft" ? `${routes.rxWrite}/${doc.id}` : null);
  }, [templateMode, doc]);

  const conflicted = saveState === "conflict";

  useEffect(() => {
    if (!editable || !doc || doc.status !== "draft" || !dirty.current || conflicted) return;
    const timer = window.setTimeout(() => void flush(), 900);
    return () => window.clearTimeout(timer);
  }, [editable, doc, content, conflicted, flush]);

  useEffect(() => {
    if (!editable || templateMode) return;
    const timer = window.setTimeout(async () => {
      setAlerts(await checkRxSafety({ medicines, allergies }));
    }, 400);

    return () => window.clearTimeout(timer);
  }, [editable, templateMode, medicines, allergies]);

  useEffect(() => {
    if (!editable) return;

    const onKey = (event: KeyboardEvent) => {
      if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
      const key = event.key.toLowerCase();
      if (key !== "z" && key !== "y") return;

      const target = event.target;
      if (target instanceof HTMLElement && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName))) return;

      event.preventDefault();
      if (key === "y" || event.shiftKey) redo();
      else undo();
    };

    window.addEventListener("keydown", onKey);

    return () => window.removeEventListener("keydown", onKey);
  }, [editable, undo, redo]);

  function nudge() {
    setNotice("Please select patient first");
    window.setTimeout(() => setNotice(""), 1800);
    const input = document.getElementById(PATIENT_SEARCH_ID) as HTMLInputElement | null;
    input?.scrollIntoView({ block: "center", behavior: "smooth" });
    window.requestAnimationFrame(() => input?.focus({ preventScroll: true }));
  }

  function toggle(key: RxSectionKey) {
    if (!patient) return nudge();
    if (!editable) return;
    setOpen((current) => (current === key ? null : key));
  }

  function openItem(section: RxSectionKey, area: string | undefined, index: number, tab?: string) {
    if (!patient) return nudge();
    if (!editable) return;
    setOpen(section);
    setFocusRequest({ section, area, index, tab, nonce: Date.now() });
  }

  function removeCustomItem(key: string, index: number) {
    change((current) => ({
      ...current,
      custom: { ...current.custom, [key]: customItems(current, key).filter((_, i) => i !== index) },
    }));
  }

  function removeItem(key: RxListKey | "medicines" | "followUp" | "specialNote", index: number) {
    change((current) => {
      if (key === "specialNote") return { ...current, specialNote: "" };
      if (key === "followUp") return { ...current, followUp: emptyContent().followUp };
      return { ...current, [key]: (current[key] as unknown[]).filter((_, i) => i !== index) };
    });
  }

  function reviewAlerts(isReviewed: boolean) {
    const ids = isReviewed ? alerts.map((alert) => alert.id) : [];
    setReviewed(ids);
    if (doc) reviewedAlerts.set(doc.id, ids);
  }

  function finalize(printAfter: boolean) {
    if (!doc) return;
    setClicked(printAfter ? "print" : "save");
    startTransition(async () => {
      const result = await toastAction(
        enqueue(() =>
          finalizeRx(
            doc.id,
            { content: contentForSave(contentRef.current, layout), chamberId, date: doc.date, lockVersion: lock.current },
            doc.patient.allergies,
            reviewed,
            (lockVersion) => {
              lock.current = lockVersion;
            },
          ),
        ),
        "Saving prescription…",
      );

      if (result.ok && result.data) {
        lock.current = result.data.lockVersion;
        dirty.current = false;
        setDoc(result.data);
        setErrors(null);
        setOpen(null);
        inertia.reload({ only: ["appointments"] });
        if (printAfter) window.setTimeout(() => window.print(), 150);
      } else if (!result.ok) {
        if (result.fieldErrors.safety) {
          toast.error(result.message);
          window.scrollTo({ top: 0, behavior: "smooth" });
        } else if (result.status === 409) {
          await refused(doc.id, result.message);
        } else {
          const messages = Object.values(result.fieldErrors);
          setErrors(messages.length > 0 ? messages : [result.message]);
        }
      }
    });
  }

  function saveTemplate(name: string, group: string) {
    startTransition(async () => {
      const { history, vitals, ...template } = contentForSave(content, layout);
      void history;
      void vitals;
      const result = await toastAction(
        saveRxTemplate(name, group, {
          ...template,
          medicines: template.medicines.filter((medicine) => medicine.name.trim()),
        }),
        "Saving template…",
      );
      if (result.ok) {
        setDialog(null);
        setDialogError(undefined);
        if (templateMode) router.push(routes.rxTemplates);
        else router.refresh();
      } else {
        setDialogError(Object.values(result.fieldErrors)[0] ?? result.message);
      }
    });
  }

  function applyTemplate(template: RxTemplate, mode: "merge" | "replace") {
    const customKeys = customKeysOf(layout);

    if (mode === "merge") {
      const added = contentItemCount(mergeTemplate(content, template.content, customKeys)) - contentItemCount(content);
      change((current) => mergeTemplate(current, template.content, customKeys), true);
      if (added > 0) toast.success(`Merged ${added} new ${added === 1 ? "item" : "items"} from “${template.name}”`);
      else toast.info(`“${template.name}” has nothing new to add`);
      return;
    }

    change((current) => replaceWithTemplate(current, template.content, customKeys), true);
    toast.success(`Template “${template.name}” loaded`);
  }

  useEffect(() => {
    if (templateMode || doc?.status !== "draft") return;
    const pending = takePendingTemplate();
    const template = pending ? templates.find((item) => item.id === pending.id) : undefined;
    if (pending && template) applyTemplate(template, pending.mode);
  }, []);

  function startFromSerial(id: number) {
    startTransition(async () => {
      const result = await startFromAppointment(id);
      if (result.ok && result.data) router.push(`${routes.rxWrite}/${result.data}`);
      else toast.error(result.ok ? "Could not start the prescription." : result.message);
    });
  }

  function renderPanel(section: PlacedSection, single: boolean) {
    const offset = offsetFor(section, single);
    const close = () => setOpen(null);
    const focusFor = (key: RxSectionKey) => (focusRequest?.section === key ? focusRequest : null);
    const panel = (body: ReactNode) => (
      <FloatingPanel title={section.title} onClose={close} offset={offset} focus={focusFor(section.key)}>
        {body}
      </FloatingPanel>
    );

    switch (section.key) {
      case "complaints":
        return panel(
          <ComplaintsPanel
            items={content.complaints}
            env={env}
            onChange={(complaints) => change((c) => ({ ...c, complaints }))}
          />,
        );
      case "history":
        return panel(
          <HistoryPanel
            history={content.history}
            gynaeHistory={content.gynaeHistory}
            packs={visiblePacks}
            focus={focusFor(section.key)}
            onChange={(history) => change((c) => ({ ...c, history }))}
            onGynaeChange={(gynaeHistory) => change((c) => ({ ...c, gynaeHistory }))}
          />,
        );
      case "examinations":
        return panel(
          <ExaminationPanel
            items={content.examinations}
            observations={content.observations}
            vitals={content.vitals}
            bodyMetrics={content.bodyMetrics}
            gynaeExam={content.gynaeExam}
            breastExam={content.breastExam}
            packs={visiblePacks}
            findings={findings}
            focus={focusFor(section.key)}
            profile={{ gender: patient?.gender ?? "male", ageYears: patient ? ageYearsOf(patient.age, patient.dateOfBirth) : null }}
            env={env}
            onChange={(examinations) => change((c) => ({ ...c, examinations }))}
            onObservationsChange={(observations) => change((c) => ({ ...c, observations }))}
            onVitalsChange={(vitals, bodyMetrics) => change((c) => ({ ...c, vitals, bodyMetrics }))}
            onGynaeExamChange={(gynaeExam) => change((c) => ({ ...c, gynaeExam }))}
            onBreastExamChange={(breastExam) => change((c) => ({ ...c, breastExam }))}
          />,
        );
      case "diagnoses":
        return panel(
          <DiagnosisPanel
            items={content.diagnoses}
            env={env}
            onChange={(diagnoses) => change((c) => ({ ...c, diagnoses }))}
          />,
        );
      case "investigations":
        return panel(
          <InvestigationPanel
            items={content.investigations}
            env={env}
            onChange={(investigations) => change((c) => ({ ...c, investigations }))}
          />,
        );
      case "medicines":
        return (
          <MedicinePanel
            items={content.medicines}
            presets={presets}
            ageYears={patient && !templateMode ? ageYearsOf(patient.age, patient.dateOfBirth) : null}
            meta={doseMeta}
            onMeta={setDoseMeta}
            focus={focusFor(section.key)}
            onChange={(next) => change((c) => ({ ...c, medicines: next }))}
            onClose={close}
            offset={offset}
          />
        );
      case "advices":
        return panel(
          <AdvicePanel
            items={content.advices}
            env={env}
            onChange={(advices) => change((c) => ({ ...c, advices }))}
          />,
        );
      case "referred":
        return panel(<ReferredPanel items={content.referrals} onChange={(referrals) => change((c) => ({ ...c, referrals }))} />);
      case "specialNote":
        return panel(<SpecialNotePanel value={content.specialNote} onChange={(specialNote) => change((c) => ({ ...c, specialNote }))} />);
      case "followUp":
        return panel(
          <FollowUpPanel
            value={content.followUp}
            onChange={(followUp) => change((c) => ({ ...c, followUp }))}
            onClose={close}
          />,
        );
      default:
        return panel(
          <CustomPanel
            sectionKey={section.key}
            options={section.custom ?? customOptions()}
            items={customItems(content, section.key)}
            onChange={(next) => change((c) => ({ ...c, custom: { ...c.custom, [section.key]: next } }))}
          />,
        );
    }
  }

  function renderSection(section: PlacedSection, single: boolean): ReactNode {
    const readOnly = !editable;
    const isOpen = open === section.key;
    const remove = (key: RxListKey | "medicines", index: number) =>
      readOnly ? undefined : () => removeItem(key, index);
    const title = (hasContent: boolean) => (
      <SectionTitle
        title={section.title}
        hint={section.printed ? undefined : "Not printed"}
        active={isOpen}
        empty={readOnly && !hasContent}
        showIcon={!readOnly}
        onClick={() => toggle(section.key)}
      />
    );
    const click = () => toggle(section.key);
    const rowClick = (area: string | undefined, index: number, tab?: string) => (readOnly ? undefined : () => openItem(section.key, area, index, tab));
    const muted = (text: string) => <span className="text-gray-600">{text}</span>;

    switch (section.key) {
      case "complaints":
        return (
          <SectionBlock>
            {title(content.complaints.length > 0)}
            {content.complaints.map((item, index) => (
              <BulletRow key={index} onClick={rowClick("complaint", index)} onDelete={remove("complaints", index)}>
                {item.text} {item.duration ? muted(item.duration) : null}{" "}
                {item.note ? muted(`- ${item.note}`) : null}
              </BulletRow>
            ))}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      case "history": {
        const groups = historyGroups(content.history);
        const gynaeLines = gynaeHistoryLines(content.gynaeHistory);

        return (
          <SectionBlock>
            {title(groups.length > 0 || gynaeLines.length > 0)}
            {groups.map((group) => (
              <div key={group.key} className="mb-2 mt-1.5">
                <p className="text-[13px] font-semibold text-slate-700">{group.label}</p>
                <div className="ml-1">
                  {group.items.map((item, index) => (
                    <BulletRow key={index} onClick={rowClick("history", index, group.key)}>
                      {item.text} {item.detail ? muted(`- ${item.detail}`) : null} {item.note ? muted(`(${item.note})`) : null}
                    </BulletRow>
                  ))}
                </div>
              </div>
            ))}
            {gynaeLines.length > 0 ? (
              <div className="mb-2 mt-1.5">
                <p className="text-[13px] font-semibold text-slate-700">Gynecology</p>
                <div className="ml-1">
                  {gynaeLines.map((line, index) => (
                    <BulletRow key={index} onClick={rowClick("history", 0, "gynecology")}>
                      {line}
                    </BulletRow>
                  ))}
                </div>
              </div>
            ) : null}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      }
      case "examinations": {
        const vitals = [...vitalLines(content.vitals), ...bodyMetricLines(content.bodyMetrics)];
        const specialty = [
          ...gynaeExamLines(content.gynaeExam).map((line) => ({ line, tab: "gynae" })),
          ...breastExamLines(content.breastExam).map((line) => ({ line, tab: "breast" })),
        ];

        return (
          <SectionBlock>
            {title(content.examinations.length > 0 || content.observations.length > 0 || vitals.length > 0 || specialty.length > 0)}
            {vitals.map((line) => (
              <BulletRow key={line} onClick={rowClick("vitals", 0, "vitals")}>
                {line}
              </BulletRow>
            ))}
            {content.observations.map((item, index) => (
              <BulletRow key={`observation-${index}`} onClick={rowClick("observation", index, "observation")} onDelete={remove("observations", index)}>
                {item.text}
                {item.note ? muted(`: ${item.note}`) : null}
              </BulletRow>
            ))}
            {content.examinations.map((item, index) => (
              <BulletRow key={index} onClick={rowClick("examination", index, "general")} onDelete={remove("examinations", index)}>
                {item.text}
                {item.value ? muted(`: ${item.value}`) : null}
              </BulletRow>
            ))}
            {specialty.map(({ line, tab }, index) => (
              <BulletRow key={`specialty-${index}`} onClick={rowClick(undefined, 0, tab)}>
                {line}
              </BulletRow>
            ))}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      }
      case "diagnoses":
        return (
          <SectionBlock>
            {title(content.diagnoses.length > 0)}
            {content.diagnoses.map((item, index) => (
              <BulletRow key={index} onClick={rowClick("diagnosis", index)} onDelete={remove("diagnoses", index)}>
                {item.text} {item.certainty !== "confirmed" ? muted(`(${item.certainty})`) : null}
              </BulletRow>
            ))}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      case "investigations":
        return (
          <SectionBlock>
            {title(content.investigations.length > 0)}
            {content.investigations.map((item, index) => (
              <BulletRow key={index} onClick={rowClick("investigation", index)} onDelete={remove("investigations", index)}>
                {item.text} {item.instruction ? muted(`(${item.instruction})`) : null}
              </BulletRow>
            ))}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      case "medicines":
        return (
          <div className="relative mb-4 min-h-[250px]">
            {readOnly ? (
              <span className="block px-2 font-serif text-3xl font-bold">℞</span>
            ) : (
              <button
                type="button"
                onClick={click}
                aria-label="Edit medicines"
                className={cn(
                  "relative flex h-[46px] w-[60px] items-center rounded p-2 transition",
                  isOpen ? "bg-slate-200" : "focus:bg-slate-200",
                )}
              >
                <RxGlyph />
              </button>
            )}
            {/* Columns: the dose line tracks, the rest of the width, the delete button. */}
            <div
              className="grid w-full divide-y divide-dashed divide-slate-300"
              style={{ gridTemplateColumns: `${RX_STEP_TRACKS} 1fr auto` }}
            >
              {content.medicines.map((medicine, index) => (
                <MedicineReadRow
                  key={index}
                  index={index}
                  medicine={medicine}
                  options={section.medicine ?? medicineOptions()}
                  onClick={rowClick("medicine", index)}
                  onDelete={remove("medicines", index)}
                />
              ))}
            </div>
            {isOpen ? renderPanel(section, single) : null}
          </div>
        );
      case "advices":
        return (
          <SectionBlock>
            {title(content.advices.length > 0)}
            {content.advices.map((item, index) => (
              <BulletRow key={index} onClick={rowClick("advice", index)} onDelete={remove("advices", index)}>
                {item}
              </BulletRow>
            ))}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      case "referred": {
        const referrals = content.referrals.filter((item) => item.name.trim() || item.note.trim());

        return (
          <SectionBlock>
            {title(referrals.length > 0)}
            {content.referrals.map((item, index) =>
              item.name.trim() || item.note.trim() ? (
                <BulletRow key={index} onClick={rowClick("referral", index)} onDelete={remove("referrals", index)}>
                  {item.name} {item.note ? muted(`${item.name ? "- " : ""}${item.note}`) : null}
                </BulletRow>
              ) : null,
            )}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      }
      case "specialNote":
        return (
          <SectionBlock>
            {title(!!content.specialNote.trim())}
            {content.specialNote.trim() ? (
              <BulletRow onClick={click} onDelete={readOnly ? undefined : () => removeItem("specialNote", 0)}>
                <span className="whitespace-pre-line">{content.specialNote}</span>
              </BulletRow>
            ) : null}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      case "followUp": {
        const text = followUpText(content.followUp, date);
        const advices = content.followUp.advices.filter((advice) => advice.trim() !== "");
        const hasFollowUp = !!text || advices.length > 0;

        return (
          <SectionBlock>
            {title(hasFollowUp)}
            {hasFollowUp ? (
              <BulletRow onClick={click} onDelete={readOnly ? undefined : () => removeItem("followUp", 0)}>
                {text} {advices.length > 0 ? muted(`${text ? "- " : ""}${advices.join(", ")}`) : null}
              </BulletRow>
            ) : null}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      }
      default: {
        const options = section.custom ?? customOptions();
        const items = customItems(content, section.key);

        return (
          <SectionBlock>
            {title(items.length > 0)}
            {items.map((item, index) => {
              const { text, extras } = customItemParts(item, options);

              return (
                <BulletRow
                  key={index}
                  onClick={rowClick("custom", index)}
                  onDelete={readOnly ? undefined : () => removeCustomItem(section.key, index)}
                >
                  {options.textarea ? <span className="whitespace-pre-line">{text}</span> : text}
                  {extras.map((extra, extraIndex) => (
                    <span key={extraIndex}> {muted(`- ${extra}`)}</span>
                  ))}
                </BulletRow>
              );
            })}
            {isOpen ? renderPanel(section, single) : null}
          </SectionBlock>
        );
      }
    }
  }

  const saveLabel: Record<SaveState, string> = {
    idle: "",
    saving: "Saving…",
    saved: "Draft saved",
    error: "Not saved",
    conflict: "Updated in another tab or device",
  };
  const pad = {
    doctor: doc?.status === "finalized" ? doctor : { ...doctor, signature: null },
    chamber,
    layout,
    patient,
    date,
    number: doc?.number ?? null,
    reference: doc?.ref ?? null,
    verifyUrl: doc?.verifyUrl ?? null,
    content,
  };
  function savedFirst() {
    if (dirty.current) toast.error("You changed this prescription after saving it. Save it again first.");
    return !dirty.current;
  }
  function startNext(appointment: Appointment) {
    if (!savedFirst()) return;
    setClicked("next");
    startTransition(async () => {
      const result = await startFromAppointment(appointment.id);
      if (!result.ok || !result.data) {
        toast.error(result.ok ? "Could not start the prescription." : result.message);
        return;
      }
      const called = await callPatient(routes.dashboardQueue, appointment.chamberId, appointment.id);
      if (called.ok) toast.success(`Serial ${appointment.serialLabel} called.`);
      else toast.error("The live queue was not updated. Call this patient from the queue page.");
      router.push(`${routes.rxWrite}/${result.data}`);
    });
  }
  function writeFollowUp() {
    if (!doc) return;
    startTransition(async () => {
      const result = await startFollowUp(doc.id);
      if (result.ok && result.data) router.push(`${routes.rxWrite}/${result.data}`);
      else toast.error(result.ok ? "Could not start the follow-up." : result.message);
    });
  }

  const finalizedDate = doc?.finalizedAt
    ? formatDay(doc.finalizedAt.slice(0, 10), { day: "numeric", month: "short", year: "numeric" })
    : "";

  /** Saved pads (paper with the header already printed) are set in Print setup; this only lasts while the page is open. */
  const settingsMenu = (
    <PrescriptionSettingsMenu notice={hideChrome ? "header & footer hidden" : undefined}>
      <QuickToggle
        label="Hide header & footer"
        hint="For this page only. To keep it, use Print setup."
        checked={hideChrome}
        onChange={setHideChrome}
      />
    </PrescriptionSettingsMenu>
  );

  const fileActions =
    doc?.status === "finalized" ? (
      <PdfActions
        name={[doc.number ?? "Prescription", patient?.name].filter(Boolean).join(" ")}
        paper={paper}
        onStart={savedFirst}
        iconOnly
        buttonClass={barIcon}
      >
        {/* A file has no pre-printed paper behind it, so the header is always included. */}
        <PrescriptionPad {...pad} print={{ ...print, showHeader: true }} />
      </PdfActions>
    ) : null;

  /** Opens the browser's print preview. Every bar has it, except a voided prescription's. */
  const previewButton =
    templateMode || !doc || editable || locked ? (
      <button type="button" disabled={!templateMode && !doc} onClick={() => window.print()} title="Preview" className={barIcon}>
        <Eye className="h-[18px] w-[18px]" aria-hidden />
        <span className="sr-only">Preview</span>
      </button>
    ) : null;

  const followUpButton =
    !templateMode && editable && doc?.status === "finalized" && chamber ? (
      <button type="button" onClick={() => setBooking(true)} title="Book a follow-up" className={barIcon}>
        <CalendarPlus className="h-[18px] w-[18px]" aria-hidden />
        <span className="sr-only">Book a follow-up</span>
      </button>
    ) : null;

  /** On the left of Save, so Save and Save & Print stay where they are when it appears. */
  const nextButton = next ? (
    <button
      type="button"
      disabled={isPending}
      onClick={() => startNext(next)}
      title={`Call ${next.patientName} and open their prescription`}
      className={cn(outlineButton, "min-w-28 sm:px-4!")}
    >
      <BusyLabel busy={clicked === "next"}>
        <span className="max-w-[11rem] truncate sm:max-xl:max-w-[7rem]">
          Next: {next.serialLabel} · {next.patientName}
        </span>
        <ArrowRight className="h-4 w-4 shrink-0" />
      </BusyLabel>
    </button>
  ) : null;

  return (
    <div className={doc?.status === "finalized" ? "pb-60 sm:pb-28 xl:pb-16" : "pb-32 sm:pb-16"}>
      <style>{`@page { size: ${paper.width}mm ${paper.height}mm; margin: 0; }`}</style>

      <PageHeader
        title={templateMode ? "New template" : doc?.number ? `Prescription ${doc.number}` : "Prescription"}
        lead={
          <TemplateSearch
            templates={templates}
            canApply={editable}
            onBlocked={patient ? undefined : nudge}
            hasContent={contentItemCount(content) > 0 || followUpText(content.followUp) !== ""}
            onApply={applyTemplate}
            className={doc?.status === "finalized" ? "max-sm:hidden" : undefined}
          />
        }
        actions={
          templateMode ? (
            <div className="flex items-center gap-2">
              <Link href={routes.rxTemplates} className={buttonStyles({ variant: "secondary" })}>
                Cancel
              </Link>
              {settingsMenu}
            </div>
          ) : (
            <HeaderActions showNew={!!doc} serials={serials} onStartSerial={startFromSerial} settings={settingsMenu} />
          )
        }
      />

      {locked ? (
        <div className="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 print:hidden">
          <Lock className="h-4 w-4 shrink-0" />
          <p className="min-w-0 flex-1">This prescription was saved on an earlier day, so it is view-only. To change anything, write a follow-up prescription.</p>
          <button type="button" disabled={isPending} onClick={writeFollowUp} className={primaryButton}>
            <BusyLabel busy={isPending}>Write follow-up</BusyLabel>
          </button>
        </div>
      ) : null}

      {editable && alerts.length > 0 ? (
        <div className="mb-3 print:hidden">
          <SafetyCard alerts={alerts} acknowledged={alerts.every((alert) => reviewed.includes(alert.id))} onAcknowledge={reviewAlerts} />
        </div>
      ) : null}

      <div className="print:hidden">
        <div style={{ minHeight: `${paper.height}mm` }} className={cn("flex flex-col rounded-lg border border-slate-200 bg-white p-4 sm:p-8")}>
          {hideChrome ? null : <ScreenHeader doctor={doctor} chamber={chamber} print={print} context={padContext} />}
          {patient ? (
            <PatientBar
              patient={patient}
              print={print}
              date={date}
              number={doc?.number ?? null}
              onHistory={doc ? () => setShowingHistory(true) : undefined}
              onEdit={doc?.status === "draft" ? () => setEditingPatient(true) : undefined}
              onChange={doc && editable && doc.revision === 1 ? () => router.push(routes.rxWriteNew) : undefined}
            />
          ) : (
            <PatientPicker chamberId={defaultChamber} />
          )}
          {doc && patient && editingPatient ? (
            <PatientModal
              open
              patient={patient}
              onClose={() => setEditingPatient(false)}
              onSaved={(saved) => {
                setDoc((current) => (current ? { ...current, patient: saved } : current));
                setEditingPatient(false);
              }}
            />
          ) : null}
          {doc && patient ? (
            <PatientHistoryPanel open={showingHistory} patient={patient} currentId={doc.id} layout={layout} onClose={closeHistory} />
          ) : null}
          <ScreenColumns
            layout={layout}
            render={(section, single) =>
              patient ? (
                renderSection(section, single)
              ) : (
                <EmptySection section={section} onClick={nudge} />
              )
            }
          />
          {hideChrome ? null : (
            <div className="mt-auto">
              <ScreenFooter print={print} context={padContext} signatureLine={layout.signatureLine} />
            </div>
          )}
        </div>
      </div>

      <div className="hidden print:block">
        <PrescriptionPad {...pad} print={print} hideChrome={hideChrome} />
      </div>

      {notice ? (
        <div className="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-md bg-[#ef4444] px-4 py-2.5 text-sm font-medium text-white shadow-lg print:hidden">
          {notice}
        </div>
      ) : null}

      <BottomBar>
        <div className={cn("flex flex-wrap items-center gap-x-5 gap-y-1", saveState !== "conflict" && "xl:shrink-0 xl:flex-nowrap sm:max-2xl:gap-x-3")}>
          {templateMode ? null : (
            <button
              type="button"
              disabled={!editable}
              onClick={() => {
                setDialogError(undefined);
                setDialog("template");
              }}
              className={barLink}
            >
              Save as Template
            </button>
          )}
          <span className="flex items-center gap-0.5">
            <button
              type="button"
              onClick={undo}
              disabled={!editable || !steps.undo}
              aria-label="Undo"
              title="Undo (Ctrl+Z)"
              className="flex h-8 w-8 items-center justify-center rounded-md text-slate-600 transition hover:bg-slate-100 hover:text-[#136AFB] disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:bg-transparent disabled:hover:text-slate-300"
            >
              <Undo2 className="h-[18px] w-[18px]" />
            </button>
            <button
              type="button"
              onClick={redo}
              disabled={!editable || !steps.redo}
              aria-label="Redo"
              title="Redo (Ctrl+Shift+Z)"
              className="flex h-8 w-8 items-center justify-center rounded-md text-slate-600 transition hover:bg-slate-100 hover:text-[#136AFB] disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:bg-transparent disabled:hover:text-slate-300"
            >
              <Redo2 className="h-[18px] w-[18px]" />
            </button>
          </span>
          {editable && saveState !== "idle" ? (
            <span
              role="status"
              className={cn(
                "inline-flex items-center gap-1 text-xs",
                saveState === "saved" && "text-emerald-600",
                saveState === "saving" && "text-slate-500",
                saveState === "error" && "text-amber-600",
                saveState === "conflict" && "text-red-600",
              )}
            >
              {saveState === "saving" ? <LoaderCircle className="h-3 w-3 animate-spin" /> : null}
              {saveState === "saved" ? <CheckCircle2 className="h-3 w-3" /> : null}
              {saveState === "error" ? <CloudOff className="h-3 w-3" /> : null}
              {saveState === "conflict" ? <RefreshCw className="h-3 w-3" /> : null}
              {saveState === "conflict" ? (
                <>
                  {saveLabel.conflict}
                  <button type="button" disabled={isPending} onClick={() => resolveConflict("mine")} className="ml-1 font-semibold underline underline-offset-2">
                    Keep my copy
                  </button>
                  <button type="button" disabled={isPending} onClick={() => resolveConflict("latest")} className="ml-1 font-semibold underline underline-offset-2">
                    Load the latest
                  </button>
                </>
              ) : (
                saveLabel[saveState]
              )}
            </span>
          ) : null}
          {doc?.status === "finalized" ? (
            <span title={`Saved ${finalizedDate}`} className="inline-flex items-center gap-1.5 text-sm text-emerald-700">
              <CheckCircle2 className="h-3.5 w-3.5" /> <span className="sm:max-2xl:sr-only">Saved {finalizedDate}</span>
            </span>
          ) : null}
          {doc?.status === "voided" ? <span className="text-sm text-slate-500">Voided</span> : null}
        </div>

        <div className="flex min-w-0 flex-wrap items-center justify-end gap-3 xl:flex-nowrap xl:whitespace-nowrap">
          {fileActions || previewButton ? (
            <span className="flex items-center gap-2">
              {fileActions}
              {previewButton}
              {followUpButton}
            </span>
          ) : null}
          {templateMode ? (
            <>
              <button
                type="button"
                disabled={isPending}
                onClick={() => {
                  setDialogError(undefined);
                  setDialog("template");
                }}
                className={primaryButton}
              >
                <BusyLabel busy={isPending}>Save template</BusyLabel>
              </button>
            </>
          ) : !doc || editable ? (
            <>
              {nextButton}
              <button
                type="button"
                disabled={!doc || isPending || saveState === "conflict"}
                onClick={() => finalize(false)}
                className={cn(outlineButton, compact)}
              >
                <BusyLabel busy={clicked === "save"}>Save</BusyLabel>
              </button>
              <button
                type="button"
                disabled={!doc || isPending || saveState === "conflict"}
                onClick={() => finalize(true)}
                className={cn(primaryButton, compact)}
              >
                <BusyLabel busy={clicked === "print"}>Save &amp; Print</BusyLabel>
              </button>
            </>
          ) : locked ? (
            <>
              {nextButton}
              <button type="button" disabled={isPending} onClick={writeFollowUp} className={primaryButton}>
                <BusyLabel busy={isPending}>Write follow-up</BusyLabel>
              </button>
            </>
          ) : null}
        </div>
      </BottomBar>

      {booking && doc?.patient ? (
        <AppointmentModal
          open
          chambers={chambers.filter((item) => item.isActive)}
          prefill={followUpForPatient(doc.patient, chamberId, doc.appointmentId, content.followUp.mode === "date" && content.followUp.date >= toISODate(new Date()) ? content.followUp.date : undefined)}
          onClose={() => setBooking(false)}
        />
      ) : null}

      <RxDialog
        open={errors !== null}
        onClose={() => setErrors(null)}
        title="Cannot save yet"
        description="Fix these items and try again."
      >
        <ul className="list-disc space-y-1 pl-5 text-sm text-gray-700">
          {(errors ?? []).map((error) => (
            <li key={error}>{error}</li>
          ))}
        </ul>
        <div className="mt-4 flex justify-end">
          <button type="button" onClick={() => setErrors(null)} className={dialogConfirm}>
            OK
          </button>
        </div>
      </RxDialog>

      <TemplateDialog
        open={dialog === "template"}
        busy={isPending}
        groups={templateGroupNames(templates)}
        error={dialogError}
        onClose={() => setDialog(null)}
        onSubmit={saveTemplate}
      />
    </div>
  );
}
