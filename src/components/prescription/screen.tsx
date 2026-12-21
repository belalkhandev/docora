"use client";

import type { CSSProperties, ReactNode } from "react";
import { History, Pencil, Plus, Repeat, Trash2 } from "lucide-react";
import { cn } from "@/lib/utils";
import { patientCellStyle, patientFieldsOf, patientGapOf, patientLabelOf, patientValue } from "@/lib/prescription/patient";
import { DEFAULT_CUSTOM_TITLE, customOptions, isCustomKey } from "@/lib/prescription/custom-sections";
import { medicineOptions } from "@/lib/prescription/medicine-options";
import type {
  RxBuiltinSectionKey,
  RxCustomOptions,
  RxMedicineOptions,
  RxLayout,
  RxPatient,
  RxPrintLayout,
  RxSectionKey,
} from "@/types/prescription";
import { PadCells, type PadContext } from "./cells";
import type { PanelOffset } from "./editor/ui";
import { LetterheadHeader, type SheetChamber, type SheetDoctor } from "./sheet";

export const SECTION_ORDER = [
  "complaints",
  "history",
  "examinations",
  "diagnoses",
  "investigations",
  "medicines",
  "advices",
  "followUp",
  "referred",
  "specialNote",
] as const satisfies readonly RxBuiltinSectionKey[];

const DEFAULT_TITLES: Record<RxBuiltinSectionKey, string> = {
  complaints: "Chief Complaints",
  history: "Past History",
  examinations: "On Examination",
  diagnoses: "Diagnosis",
  investigations: "Investigation",
  medicines: "Rx",
  advices: "Advise",
  followUp: "Follow-up",
  referred: "Referred",
  specialNote: "Special Note",
};

export interface PlacedSection {
  key: RxSectionKey;
  title: string;
  column: "left" | "right";
  printed: boolean;
  custom?: RxCustomOptions;
  medicine?: RxMedicineOptions;
}

export function placeSections(layout: RxLayout) {
  const seen = new Set<string>();
  const known = layout.sections.filter((section) => {
    const valid = isCustomKey(section.key) || (SECTION_ORDER as readonly string[]).includes(section.key);
    if (!valid || seen.has(section.key)) return false;
    seen.add(section.key);
    return true;
  });
  const missing = SECTION_ORDER.filter((key) => !seen.has(key));
  const ordered: PlacedSection[] = [
    ...missing.map((key): PlacedSection => ({ key, title: DEFAULT_TITLES[key], column: "left", printed: true })),
    ...known.map((section): PlacedSection => {
      const custom = isCustomKey(section.key);

      return {
        key: section.key,
        title:
          section.title ||
          (custom ? DEFAULT_CUSTOM_TITLE : DEFAULT_TITLES[section.key as RxBuiltinSectionKey]),
        column: section.column,
        printed: section.visible && section.print !== false,
        ...(custom ? { custom: customOptions(section.custom) } : {}),
        ...(section.key === "medicines" ? { medicine: medicineOptions(section.medicine) } : {}),
      };
    }),
  ];
  const left = ordered.filter((section) => section.column === "left");
  const right = ordered.filter((section) => section.column === "right");
  const single = left.length === 0 || right.length === 0;

  return {
    single,
    leftWidth: Math.min(60, Math.max(20, layout.leftWidth)),
    left: single ? [...left, ...right] : left,
    right: single ? [] : right,
  };
}

export function offsetFor(section: PlacedSection, single: boolean): PanelOffset {
  if (section.key === "medicines") {
    return section.column === "right" && !single ? { x: 116, y: -254 } : { x: 0, y: 48 };
  }

  return section.column === "left" || single ? { x: 184, y: -160 } : { align: "right", y: 48 };
}

export function ScreenHeader({
  doctor,
  chamber,
  print,
  context,
}: {
  doctor: SheetDoctor;
  chamber: SheetChamber | null;
  print: RxPrintLayout;
  context: PadContext;
}) {
  if (!print.showHeader) {
    return (
      <section
        style={{ minHeight: `${Math.max(12, print.headerSpace)}mm` }}
        className="flex items-center justify-center rounded-md border border-dashed border-slate-200 text-xs text-slate-400"
      >
        Header left blank for the pre-printed pad
      </section>
    );
  }

  if (chamber?.letterhead) {
    return (
      <section className="pb-1">
        <LetterheadHeader letterhead={chamber.letterhead} doctor={doctor} />
      </section>
    );
  }

  if (print.headerBanner) {
    return (
      <section className="pb-1">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={print.headerBanner} alt="" className="block h-auto w-full" />
      </section>
    );
  }

  if (print.headerCells.length > 0) {
    return (
      <section className="min-h-[6rem] pb-1">
        <PadCells cells={print.headerCells} context={context} />
      </section>
    );
  }

  const small = "text-xs text-slate-600";

  return (
    <section className="flex min-h-[6rem] justify-between gap-6 pb-1">
      <div className="w-1/2">
        <p className="text-base font-bold text-slate-800">{doctor.name}</p>
        <p className={small}>{doctor.degrees}</p>
        <p className={small}>{doctor.specialty} specialist</p>
        <p className={small}>BMDC Reg. No: {doctor.registrationNumber}</p>
      </div>
      {chamber ? (
        <div className="w-1/2 text-right">
          <p className="text-base font-semibold text-slate-800">{chamber.name}</p>
          <p className={small}>{chamber.address}</p>
          <p className={small}>
            {chamber.area}, {chamber.city}
          </p>
          <p className={small}>Phone: {chamber.phone}</p>
        </div>
      ) : null}
    </section>
  );
}

export function ScreenFooter({
  print,
  context,
  signatureLine = true,
}: {
  print: RxPrintLayout;
  context: PadContext;
  signatureLine?: boolean;
}) {
  if (!print.showFooter) {
    return (
      <section
        style={{ minHeight: `${Math.max(12, print.footerSpace ?? 0)}mm` }}
        className="mt-4 flex items-center justify-center rounded-md border border-dashed border-slate-200 text-xs text-slate-400"
      >
        Footer left blank for the pre-printed pad
      </section>
    );
  }

  if (print.footerBanner) {
    return (
      <section className="pt-0">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={print.footerBanner} alt="" className="block h-auto w-full" />
      </section>
    );
  }

  if (print.footerCells.length > 0) {
    return (
      <section className="pt-0">
        <PadCells cells={print.footerCells} context={context} signatureLine={signatureLine} hideSignature />
      </section>
    );
  }

  if (!print.footerText) return null;

  return (
    <section className="text-center text-sm text-slate-600">
      <p className="whitespace-pre-line">{print.footerText}</p>
    </section>
  );
}

export function PatientBar({
  patient,
  print,
  date,
  number,
  onHistory,
  onEdit,
  onChange,
}: {
  patient: RxPatient;
  print: RxPrintLayout;
  date: string;
  number: string | null;
  onHistory?: () => void;
  onEdit?: () => void;
  onChange?: () => void;
}) {
  return (
    <section
      className="relative mt-6 border-y border-slate-500 px-2 py-2 text-base text-slate-900"
      style={print.patientSpaceTop !== undefined ? { marginTop: `${print.patientSpaceTop}in` } : undefined}
    >
      <div className={cn("flex flex-wrap", onEdit || onChange ? "sm:pr-60" : onHistory && "sm:pr-28")} style={{ columnGap: `${patientGapOf(print)}in`, rowGap: `${patientGapOf(print) / 2}in` }}>
        {patientFieldsOf(print).map((field) => {
          const value = patientValue(field, patient, date, number, print);
          if (!value && field !== "name" && field !== "date") return null;
          const cell = patientCellStyle(print, field);

          return (
            <div key={field} style={cell.slot} className="min-w-0">
              <div style={cell.box} className={cell.fixed ? "break-words" : "whitespace-nowrap"}>
                <span className="font-semibold">{patientLabelOf(print, field)}</span>: {value}
              </div>
            </div>
          );
        })}
      </div>
      {onHistory || onEdit || onChange ? (
        <div className="mt-1 flex items-center justify-end gap-1 text-sm sm:absolute sm:right-2 sm:top-2 sm:mt-0">
          {onHistory ? (
            <button
              type="button"
              onClick={onHistory}
              className="inline-flex items-center gap-1 rounded px-2 py-1 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
            >
              <History className="h-3.5 w-3.5" strokeWidth={1.75} />
              History
            </button>
          ) : null}
          {onEdit ? (
            <button
              type="button"
              onClick={onEdit}
              className="inline-flex items-center gap-1 rounded px-2 py-1 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
            >
              <Pencil className="h-3.5 w-3.5" strokeWidth={1.75} />
              Edit
            </button>
          ) : null}
          {onChange ? (
            <button
              type="button"
              onClick={onChange}
              className="inline-flex items-center gap-1 rounded px-2 py-1 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
            >
              <Repeat className="h-3.5 w-3.5" strokeWidth={1.75} />
              Change
            </button>
          ) : null}
        </div>
      ) : null}
    </section>
  );
}

export function ScreenColumns({
  layout,
  render,
}: {
  layout: RxLayout;
  render: (section: PlacedSection, single: boolean) => ReactNode;
}) {
  const { single, leftWidth, left, right } = placeSections(layout);

  return (
    <section
      style={single ? undefined : ({ "--left-width": `${leftWidth}%` } as CSSProperties)}
      className="flex flex-1 flex-col border-b border-slate-500 md:flex-row"
    >
      <div
        className={cn(
          "shrink-0 pb-6 pt-6",
          single ? "w-full" : "md:w-[var(--left-width)] md:pr-6",
        )}
      >
        {left.map((section) => (
          <div key={section.key}>{render(section, single)}</div>
        ))}
      </div>
      {!single ? <div className="my-4 hidden w-px shrink-0 self-stretch bg-slate-500 md:block" /> : null}
      {!single ? (
        <div className="relative flex-1 pb-6 pt-4 md:pl-10 md:pt-10">
          {right.map((section) => (
            <div key={section.key}>{render(section, single)}</div>
          ))}
        </div>
      ) : null}
    </section>
  );
}

export function SectionBlock({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <div className={cn("relative min-h-[8rem] pb-4", className)}>
      {children}
    </div>
  );
}

export function RxGlyph() {
  return (
    <span className="relative inline-flex h-9 w-[46px] items-end">
      <svg viewBox="0 0 40 46" className="h-9 w-8 text-slate-900" fill="none" stroke="currentColor" strokeWidth="4.4" strokeLinejoin="round">
        <path d="M5 44V4h12a9.5 9.5 0 0 1 0 19H5" />
        <path d="M15 23l21 21M36.5 26L21 44" />
      </svg>
      <Plus className="absolute bottom-0 right-0 h-[15px] w-[15px] text-slate-900" strokeWidth={1.5} />
    </span>
  );
}

export function SectionTitle({
  title,
  hint,
  active,
  empty,
  onClick,
  showIcon = true,
}: {
  title: string;
  hint?: string;
  active?: boolean;
  empty?: boolean;
  onClick?: () => void;
  showIcon?: boolean;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        "group flex w-full items-center gap-2 py-1.5 text-left transition",
        empty ? "text-gray-300" : "text-slate-900",
      )}
    >
      <h3 className="text-xs font-bold uppercase">
        {title}
        {hint ? <span className="ml-2 text-[10px] font-normal normal-case tracking-normal text-slate-400">{hint}</span> : null}
      </h3>
      {showIcon ? (
        <span
          className={cn(
            "flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#136AFB] text-white transition",
            active ? "ring-2 ring-blue-200" : "group-hover:bg-[#0f57d1]",
          )}
        >
          <Plus className="h-[13px] w-[13px]" strokeWidth={2.25} />
        </span>
      ) : null}
    </button>
  );
}

export function BulletRow({
  children,
  onClick,
  onDelete,
}: {
  children: ReactNode;
  onClick?: () => void;
  onDelete?: () => void;
}) {
  return (
    <div
      className={cn("group flex items-start gap-2 rounded pr-1 hover:bg-slate-50", onClick && "cursor-pointer")}
      onClick={onClick}
    >
      <span className="mt-[9px] h-1.5 w-1.5 shrink-0 rounded-full bg-slate-300" />
      <div className="min-w-0 flex-1 text-[15px] leading-6 text-slate-900">{children}</div>
      {onDelete ? (
        <button
          type="button"
          aria-label="Remove"
          onClick={(event) => {
            event.stopPropagation();
            onDelete();
          }}
          className="p-1 opacity-0 transition group-hover:opacity-100"
        >
          <Trash2 className="h-4 w-4 text-red-500" />
        </button>
      ) : null}
    </div>
  );
}
