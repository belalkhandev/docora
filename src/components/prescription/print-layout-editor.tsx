"use client";

import { useRef, useState, useTransition } from "react";
import Link from "next/link";
import {
  AlignCenter,
  AlignLeft,
  AlignRight,
  Bold,
  ChevronRight,
  GripVertical,
  ImagePlus,
  Italic,
  LayoutTemplate,
  LoaderCircle,
  PencilLine,
  Plus,
  Printer,
  RefreshCw,
  Trash2,
  Underline,
  X,
} from "lucide-react";
import { toast } from "sonner";
import { saveRxPrintLayout } from "@/actions/prescriptions";
import { routes } from "@/config/site";
import { sampleContent, samplePatient } from "@/lib/prescription/content";
import { cn } from "@/lib/utils";
import type { Chamber } from "@/types/doctor";
import {
  RX_PAPERS,
  type RxCell,
  type RxPatientField,
  type RxPrintLayout,
  type RxSettings,
} from "@/types/prescription";
import { FOOTER_TOKENS, HEADER_TOKENS, PATIENT_FIELD_DEFS, PadCells, type PadContext } from "./cells";
import { PrescriptionPad } from "./pad";
import { paperDims, type SheetDoctor } from "./sheet";
import { Select } from "@/components/ui/select";

type Tab = "setup" | "header" | "patient" | "body" | "footer";

const FONT_SIZES = [8, 8.5, 9, 9.5, 10, 10.5, 11, 12];
const MAX_BYTES = 3 * 1024 * 1024;

const toIn = (mm: number) => Math.round((mm / 25.4) * 100) / 100;
const toMm = (inches: number) => Math.min(40, Math.max(0, Math.round(inches * 25.4 * 10) / 10));

const inputClass =
  "h-11 w-full rounded-md border-0 px-3 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]";

interface PrintLayoutEditorProps {
  doctor: SheetDoctor;
  chamber: Chamber | null;
  settings: RxSettings;
}

interface PatientRow {
  key: RxPatientField;
  label: string;
  checked: boolean;
  width: number;
  sample: string;
}

function rowsFrom(print: RxPrintLayout): PatientRow[] {
  const order = [
    ...print.patientFields,
    ...PATIENT_FIELD_DEFS.map((item) => item.key).filter((key) => !print.patientFields.includes(key)),
  ];

  return order.map((key) => {
    const definition = PATIENT_FIELD_DEFS.find((item) => item.key === key)!;

    return {
      key,
      label: print.patientLabels[key] || definition.label,
      checked: print.patientFields.includes(key),
      width: print.patientWidths[key] || definition.width,
      sample: definition.sample,
    };
  });
}

export function PrintLayoutEditor({ doctor, chamber, settings }: PrintLayoutEditorProps) {
  const [tab, setTab] = useState<Tab>("setup");
  const [print, setPrint] = useState(settings.print);
  const [rows, setRows] = useState(() => rowsFrom(settings.print));
  const [activeMargin, setActiveMargin] = useState<"top" | "right" | "bottom" | "left" | null>(null);
  const [isPending, startTransition] = useTransition();
  const { layout } = settings;

  const set = (patch: Partial<RxPrintLayout>) => setPrint((current) => ({ ...current, ...patch }));
  const payload = (): RxPrintLayout => ({
    ...print,
    patientFields: rows.filter((row) => row.checked).map((row) => row.key),
    patientLabels: Object.fromEntries(rows.map((row) => [row.key, row.label.trim()]).filter(([, label]) => label)),
    patientWidths: Object.fromEntries(rows.map((row) => [row.key, Math.min(60, Math.max(5, Math.round(row.width)))])),
  });

  function save() {
    startTransition(async () => {
      const result = await saveRxPrintLayout(payload());
      if (result.ok) toast.success("Print layout saved");
      else toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  const paper = paperDims(print);
  const portrait = print.orientation === "portrait";
  const width = toIn(paper.width);
  const height = toIn(paper.height);
  const margins = print.margins;
  const context: PadContext = { doctor, chamber, number: "RX-000123", dated: "17-09-2026" };

  const tabs: { key: Tab; label: string }[] = [
    { key: "setup", label: "Page Setup" },
    { key: "header", label: "Header Section" },
    { key: "patient", label: "Patient Section" },
    { key: "body", label: "Body Section" },
    { key: "footer", label: "Footer Section" },
  ];

  const defaultHeaderCells: RxCell[] = [
    { width: 55, content: "{doctor_name}\n{degrees}\n{specialty}\nBMDC Reg. No: {bmdc_no}" },
    { width: 45, content: "{chamber_name}\n{chamber_address}\nPhone: {phone}", align: "right" },
  ];
  const defaultFooterCells: RxCell[] = [
    { width: 60, content: print.footerText || "Please bring this prescription on your next visit.", align: "center" },
    { width: 40, content: "{signature}" },
  ];

  return (
    <div>
      <style>{`@page { size: ${paper.width}mm ${paper.height}mm; margin: 0; }`}</style>

      <div className="mb-4 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <nav className="flex items-center gap-1 text-sm">
          <span className="text-slate-500">Prescription</span>
          <ChevronRight className="h-4 w-4 text-slate-400" />
          <span className="font-medium text-slate-700">Print Layout</span>
        </nav>
        <div className="flex gap-2">
          <button
            type="button"
            onClick={() => window.print()}
            className="inline-flex items-center gap-2 rounded-md border border-[#136AFB] bg-white px-4 py-2 text-sm font-semibold text-[#136AFB] hover:bg-[#136AFB] hover:text-white"
          >
            <Printer className="h-4 w-4" /> Print test page
          </button>
          <button
            type="button"
            disabled={isPending}
            onClick={save}
            className="inline-flex items-center gap-2 rounded-md bg-[#136AFB] px-6 py-2 text-sm font-semibold text-white hover:bg-[#0f57d1] disabled:opacity-50"
          >
            {isPending ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : null} Save
          </button>
        </div>
      </div>

      <div className="mb-8 rounded-lg bg-white p-4 shadow sm:p-6 lg:p-8 print:hidden">
        <div className="mb-6 flex max-w-3xl overflow-x-auto rounded-lg bg-slate-100 p-1">
          {tabs.map((item) => (
            <button
              key={item.key}
              type="button"
              onClick={() => setTab(item.key)}
              className={cn(
                "flex-1 shrink-0 whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium transition",
                tab === item.key ? "bg-white text-[#136AFB] shadow" : "text-slate-600 hover:text-slate-900",
              )}
            >
              {item.label}
            </button>
          ))}
        </div>

        {tab === "setup" ? (
          <div className="flex flex-col gap-10 xl:flex-row xl:gap-16">
            <div className="flex h-[420px] items-center justify-center bg-slate-100 sm:h-[720px] xl:w-1/2">
              <div className="relative flex h-[90%] w-[85%] flex-col items-center justify-center">
                <div className="absolute left-0 right-0 top-0 mx-auto flex w-[80%] items-center gap-3 text-xs text-slate-700">
                  <div className="h-px flex-1 bg-slate-800" /> Total Width: {width} in{" "}
                  <div className="h-px flex-1 bg-slate-800" />
                </div>
                <div className={cn("relative mt-6 bg-white shadow", portrait ? "h-[92%] w-[68%]" : "h-[62%] w-[92%]")}>
                  {(["top", "right", "bottom", "left"] as const).map((side) => {
                    const active = activeMargin === side;
                    const tone = active ? "border-[#136AFB]" : "border-slate-300";
                    const badge = active ? "bg-[#136AFB]" : "bg-slate-300";
                    const size = `${Math.max(12, toIn(margins[side]) * 40)}px`;
                    const value = toIn(margins[side]);
                    if (side === "top") {
                      return (
                        <div key={side} className={cn("absolute inset-x-0 top-0 flex flex-col items-center border-b border-dotted", tone)} style={{ height: size }}>
                          <span className={cn("absolute -bottom-4 rounded px-2 py-1 text-xs text-white", badge)}>{value}</span>
                        </div>
                      );
                    }
                    if (side === "bottom") {
                      return (
                        <div key={side} className={cn("absolute inset-x-0 bottom-0 flex flex-col items-center border-t border-dotted", tone)} style={{ height: size }}>
                          <span className={cn("absolute -top-4 rounded px-2 py-1 text-xs text-white", badge)}>{value}</span>
                        </div>
                      );
                    }
                    if (side === "left") {
                      return (
                        <div key={side} className={cn("absolute inset-y-0 left-0 flex items-center border-r border-dotted", tone)} style={{ width: size }}>
                          <span className={cn("absolute -right-6 rounded px-2 py-1 text-xs text-white", badge)}>{value}</span>
                        </div>
                      );
                    }
                    return (
                      <div key={side} className={cn("absolute inset-y-0 right-0 flex items-center border-l border-dotted", tone)} style={{ width: size }}>
                        <span className={cn("absolute -left-6 rounded px-2 py-1 text-xs text-white", badge)}>{value}</span>
                      </div>
                    );
                  })}
                  <div className="absolute inset-16 space-y-2 opacity-60">
                    <div className="flex justify-between">
                      <div className="h-3 w-24 bg-slate-300" />
                      <div className="h-3 w-20 bg-slate-300" />
                    </div>
                    <div className="h-2 w-16 bg-slate-200" />
                    <div className="h-2 w-28 bg-slate-200" />
                    <div className="my-3 h-px bg-slate-300" />
                    <div className="flex gap-3">
                      <div className="w-1/3 space-y-2 border-r border-slate-200 pr-2">
                        {[1, 2, 3, 4, 5].map((i) => (
                          <div key={i} className="h-2 bg-slate-200" />
                        ))}
                      </div>
                      <div className="flex-1 space-y-2">
                        {[1, 2, 3, 4, 5, 6].map((i) => (
                          <div key={i} className="h-2 bg-slate-200" />
                        ))}
                      </div>
                    </div>
                  </div>
                </div>
                <p className="mt-3 text-xs text-slate-700">Total Height: {height} in</p>
              </div>
            </div>
            <div className="space-y-6 xl:w-1/2">
              <div className="grid grid-cols-2 gap-4">
                <Field label="Paper size">
                  <Select bare
                    value={print.paper}
                    onChange={(event) => set({ paper: event.target.value as RxPrintLayout["paper"] })}
                    className={inputClass}
                  >
                    {RX_PAPERS.map((paperName) => (
                      <option key={paperName} value={paperName}>
                        {paperName}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Orientation">
                  <div className="flex h-11 overflow-hidden rounded-md ring-1 ring-slate-200">
                    {(["portrait", "landscape"] as const).map((option) => (
                      <button
                        key={option}
                        type="button"
                        onClick={() => set({ orientation: option })}
                        className={cn(
                          "flex-1 text-sm font-medium capitalize",
                          print.orientation === option ? "bg-[#136AFB] text-white" : "text-slate-600 hover:bg-slate-50",
                        )}
                      >
                        {option}
                      </button>
                    ))}
                  </div>
                </Field>
                <Field label="Width (in)">
                  <input type="number" readOnly value={width} className={cn(inputClass, "bg-slate-50")} />
                </Field>
                <Field label="Height (in)">
                  <input type="number" readOnly value={height} className={cn(inputClass, "bg-slate-50")} />
                </Field>
              </div>
              <div>
                <p className="mb-2 text-sm font-semibold text-slate-800">Margins (in)</p>
                <div className="grid grid-cols-4 gap-3">
                  {(["top", "right", "bottom", "left"] as const).map((side) => (
                    <Field key={side} label={side[0].toUpperCase() + side.slice(1)}>
                      <input
                        type="number"
                        step={0.1}
                        min={0}
                        max={1.5}
                        value={toIn(margins[side])}
                        onFocus={() => setActiveMargin(side)}
                        onBlur={() => setActiveMargin(null)}
                        onChange={(event) => set({ margins: { ...margins, [side]: toMm(Number(event.target.value)) } })}
                        className={inputClass}
                      />
                    </Field>
                  ))}
                </div>
              </div>
              <div className="grid grid-cols-2 gap-4">
                <Field label="Base font size">
                  <Select bare
                    value={print.fontSize}
                    onChange={(event) => set({ fontSize: Number(event.target.value) })}
                    className={inputClass}
                  >
                    {[...new Set([...FONT_SIZES, print.fontSize])]
                      .sort((a, b) => a - b)
                      .map((size) => (
                        <option key={size} value={size}>
                          {size} pt
                        </option>
                      ))}
                  </Select>
                </Field>
              </div>
            </div>
          </div>
        ) : null}

        {tab === "header" ? (
          <ColumnsEditor
            title="Header Section"
            context={context}
            visible={print.showHeader}
            onVisible={(showHeader) => set({ showHeader })}
            visibleLabel="Print this header (turn off for a pre-printed pad)"
            cells={print.headerCells}
            onChange={(headerCells) => set({ headerCells })}
            banner={print.headerBanner}
            onBanner={(headerBanner) => set({ headerBanner })}
            defaults={defaultHeaderCells}
            tokens={HEADER_TOKENS}
            standardNote="Using the standard header: your name, degrees and registration on one side, the chamber details on the other."
            hiddenExtra={
              <label className="mt-4 flex max-w-xs items-center gap-3 text-sm text-slate-600">
                Blank space (mm)
                <input
                  type="number"
                  min={0}
                  max={80}
                  value={print.headerSpace}
                  onChange={(event) => set({ headerSpace: Math.min(80, Math.max(0, Number(event.target.value) || 0)) })}
                  className={cn(inputClass, "h-9 w-24")}
                />
              </label>
            }
          />
        ) : null}

        {tab === "footer" ? (
          <ColumnsEditor
            title="Footer Section"
            context={context}
            visible={print.showFooter}
            onVisible={(showFooter) => set({ showFooter })}
            visibleLabel="Print the footer"
            cells={print.footerCells}
            onChange={(footerCells) => set({ footerCells })}
            banner={print.footerBanner}
            onBanner={(footerBanner) => set({ footerBanner })}
            defaults={defaultFooterCells}
            tokens={FOOTER_TOKENS}
            signatureLine={layout.signatureLine}
            standardNote="Using the standard footer: a short note and your signature on the right."
            standardExtra={
              <label className="mx-auto mt-4 block max-w-md text-left text-xs font-semibold text-slate-600">
                Footer note
                <input
                  value={print.footerText}
                  maxLength={200}
                  onChange={(event) => set({ footerText: event.target.value })}
                  className={cn(inputClass, "mt-1 bg-white")}
                />
              </label>
            }
          />
        ) : null}

        {tab === "patient" ? (
          <div>
            <h2 className="pb-4 text-xl font-bold text-gray-900">Patient Section</h2>
            <hr className="mb-6" />
            <div className="mb-6 flex flex-wrap items-center gap-y-1 border-y border-slate-500 bg-white px-2 py-2.5 text-[15px]">
              {rows
                .filter((row) => row.checked)
                .map((row) => (
                  <span key={row.key} className="pr-4" style={{ width: `${row.width}%` }}>
                    <b>{row.label}:</b> <span className="text-slate-500">{row.sample}</span>
                  </span>
                ))}
            </div>
            <PatientFields rows={rows} onChange={setRows} />
          </div>
        ) : null}

        {tab === "body" ? (
          <div className="flex flex-col items-center gap-6 py-10 text-center">
            <div className="flex h-44 w-32 flex-col gap-2 rounded-md bg-white p-3 shadow ring-1 ring-slate-200">
              <div className="h-2 w-16 bg-slate-300" />
              <div className="h-px bg-slate-300" />
              <div className="flex flex-1 gap-2">
                <div className="w-1/3 space-y-1.5 border-r border-slate-200 pr-1">
                  {[1, 2, 3, 4].map((i) => (
                    <div key={i} className="h-1.5 bg-slate-200" />
                  ))}
                </div>
                <div className="flex-1 space-y-1.5">
                  <span className="font-serif text-sm font-bold">℞</span>
                  {[1, 2, 3].map((i) => (
                    <div key={i} className="h-1.5 bg-slate-200" />
                  ))}
                </div>
              </div>
            </div>
            <div>
              <h2 className="text-xl font-bold text-slate-900">Body Section</h2>
              <p className="mx-auto max-w-md pt-1 text-sm text-slate-500">
                Choose which sections appear, their order, column, titles and fonts on the prescription layout editor.
              </p>
            </div>
            <Link
              href={routes.rxLayout}
              className="inline-flex items-center gap-2 rounded-md bg-[#136AFB] px-6 py-3 text-sm font-semibold text-white hover:bg-[#0f57d1]"
            >
              <LayoutTemplate className="h-[18px] w-[18px]" /> Edit prescription layout
            </Link>
          </div>
        ) : null}
      </div>

      <div className="hidden print:block">
        <PrescriptionPad
          doctor={doctor}
          chamber={chamber}
          layout={layout}
          print={payload()}
          patient={samplePatient()}
          date="2026-09-17"
          number="RX-000123"
          content={sampleContent()}
        />
      </div>
    </div>
  );
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <label className="block text-xs font-semibold text-slate-600">
      {label}
      <div className="mt-1">{children}</div>
    </label>
  );
}

function PatientFields({ rows, onChange }: { rows: PatientRow[]; onChange: (rows: PatientRow[]) => void }) {
  const [dragIndex, setDragIndex] = useState<number | null>(null);
  const set = (index: number, patch: Partial<PatientRow>) =>
    onChange(rows.map((row, i) => (i === index ? { ...row, ...patch } : row)));

  function drop(index: number) {
    if (dragIndex === null || dragIndex === index) return;
    const next = [...rows];
    const [moved] = next.splice(dragIndex, 1);
    next.splice(index, 0, moved);
    onChange(next);
    setDragIndex(null);
  }

  return (
    <div className="max-w-3xl space-y-3">
      {rows.map((row, index) => (
        <div
          key={row.key}
          draggable
          onDragStart={() => setDragIndex(index)}
          onDragOver={(event) => event.preventDefault()}
          onDrop={() => drop(index)}
          className="flex items-center gap-4 rounded-md bg-slate-50 px-3 py-2"
        >
          <GripVertical className="h-4 w-4 shrink-0 cursor-move text-slate-400" />
          <input
            type="checkbox"
            checked={row.checked}
            onChange={(event) => set(index, { checked: event.target.checked })}
            aria-label={`Show ${row.label}`}
            className="h-5 w-5"
          />
          <input
            value={row.label}
            onChange={(event) => set(index, { label: event.target.value })}
            maxLength={30}
            aria-label="Label"
            className={cn(inputClass, "h-9 w-48")}
          />
          <span className="text-xs text-slate-500">Width</span>
          <input
            type="range"
            min={5}
            max={60}
            value={row.width}
            onChange={(event) => set(index, { width: Number(event.target.value) })}
            aria-label="Width"
            className="flex-1 accent-[#136AFB]"
          />
          <span className="w-10 text-right text-sm text-slate-700">{row.width}%</span>
        </div>
      ))}
    </div>
  );
}

function BannerPicker({ value, onChange }: { value: string | null; onChange: (value: string | null) => void }) {
  const input = useRef<HTMLInputElement>(null);

  function upload(file: File) {
    if (file.size > MAX_BYTES) {
      toast.error("The image must be 3 MB or smaller");
      return;
    }
    const reader = new FileReader();
    reader.onload = () => onChange(typeof reader.result === "string" ? reader.result : null);
    reader.readAsDataURL(file);
    if (input.current) input.current.value = "";
  }

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">
        Upload a ready-made design and it prints across the full width of the page, between your margins. PNG, JPG, WEBP
        or SVG, up to 3 MB.
      </p>

      {value ? (
        <div className="bg-slate-100 p-4">
          <div className="bg-white">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={value} alt="Banner preview" className="block h-auto w-full" />
          </div>
        </div>
      ) : (
        <button
          type="button"
          onClick={() => input.current?.click()}
          className="flex w-full flex-col items-center gap-2 rounded-md border border-dashed border-slate-300 px-4 py-12 text-sm text-slate-500 hover:border-[#136AFB] hover:text-[#136AFB]"
        >
          <ImagePlus className="h-[22px] w-[22px]" />
          Choose an image
        </button>
      )}

      {value ? (
        <div className="flex items-center gap-4">
          <button
            type="button"
            onClick={() => input.current?.click()}
            className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:border-[#136AFB] hover:text-[#136AFB]"
          >
            <RefreshCw className="h-4 w-4" /> Replace image
          </button>
          <button
            type="button"
            onClick={() => onChange(null)}
            className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-red-600"
          >
            <Trash2 className="h-4 w-4" /> Remove
          </button>
        </div>
      ) : null}

      <input
        ref={input}
        type="file"
        accept="image/png,image/jpeg,image/webp,image/svg+xml,.svg"
        className="hidden"
        onChange={(event) => {
          const file = event.target.files?.[0];
          if (file) upload(file);
        }}
      />
    </div>
  );
}

interface Editing {
  index: number;
  type: NonNullable<RxCell["type"]>;
  content: string;
  align: NonNullable<RxCell["align"]>;
}

function ColumnsEditor({
  title,
  context,
  visible,
  onVisible,
  visibleLabel,
  cells,
  onChange,
  banner,
  onBanner,
  defaults,
  tokens,
  signatureLine = true,
  standardNote,
  standardExtra,
  hiddenExtra,
}: {
  title: string;
  context: PadContext;
  visible: boolean;
  onVisible: (visible: boolean) => void;
  visibleLabel: string;
  cells: RxCell[];
  onChange: (cells: RxCell[]) => void;
  banner: string | null;
  onBanner: (banner: string | null) => void;
  defaults: RxCell[];
  tokens: string[];
  signatureLine?: boolean;
  standardNote: string;
  standardExtra?: React.ReactNode;
  hiddenExtra?: React.ReactNode;
}) {
  const [editing, setEditing] = useState<Editing | null>(null);
  const [bannerMode, setBannerMode] = useState(!!banner);
  const textarea = useRef<HTMLTextAreaElement>(null);
  const total = cells.reduce((sum, cell) => sum + cell.width, 0);
  const set = (index: number, patch: Partial<RxCell>) =>
    onChange(cells.map((cell, i) => (i === index ? { ...cell, ...patch } : cell)));
  const filled = (cell: RxCell) => cell.type === "image" || cell.type === "barcode" || !!cell.content;

  function wrapSelection(marker: string) {
    const element = textarea.current;
    if (!element || !editing) return;
    const start = element.selectionStart;
    const end = element.selectionEnd;
    const selected = editing.content.slice(start, end);
    setEditing({
      ...editing,
      content: `${editing.content.slice(0, start)}${marker}${selected}${marker}${editing.content.slice(end)}`,
    });
    requestAnimationFrame(() => {
      element.focus();
      element.setSelectionRange(start + marker.length, start + marker.length + selected.length);
    });
  }

  return (
    <div>
      <div className="flex items-center justify-between pb-4">
        <h2 className="text-xl font-bold text-gray-900">{title}</h2>
        <label className="flex items-center gap-2 text-sm text-slate-600">
          <input
            type="checkbox"
            checked={visible}
            onChange={(event) => onVisible(event.target.checked)}
            className="h-4 w-4"
          />{" "}
          {visibleLabel}
        </label>
      </div>
      <hr className="mb-6" />
      {visible ? (
        <div className="mb-6 inline-flex rounded-md bg-slate-100 p-1 text-sm">
          {[
            { key: false, label: "Columns" },
            { key: true, label: "Banner image" },
          ].map((option) => (
            <button
              key={option.label}
              type="button"
              onClick={() => {
                setBannerMode(option.key);
                if (!option.key && banner) onBanner(null);
              }}
              className={cn(
                "rounded px-4 py-1.5 font-medium transition",
                bannerMode === option.key ? "bg-white text-[#136AFB] shadow-sm" : "text-slate-600 hover:text-slate-900",
              )}
            >
              {option.label}
            </button>
          ))}
        </div>
      ) : null}
      {!visible ? (
        <>
          <p className="rounded-md bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">
            This part is left blank on the printed page.
          </p>
          {hiddenExtra}
        </>
      ) : bannerMode ? (
        <BannerPicker value={banner} onChange={onBanner} />
      ) : cells.length === 0 ? (
        <div className="rounded-md bg-slate-50 px-4 py-10 text-center">
          <p className="text-sm text-slate-600">{standardNote}</p>
          {standardExtra}
          <button
            type="button"
            onClick={() => onChange(defaults)}
            className="mt-4 inline-flex items-center gap-1.5 rounded-md bg-[#136AFB] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0f57d1]"
          >
            <PencilLine className="h-4 w-4" /> Design my own columns
          </button>
        </div>
      ) : (
        <>
          <div className="mb-6 overflow-x-auto bg-slate-100 p-4">
            <div className="flex w-full min-w-[480px] divide-x divide-slate-200">
              {cells.map(
                (cell, index) =>
                  cell.width > 5 && (
                    <div
                      key={index}
                      className={cn(
                        "group relative min-h-[150px] bg-white p-3",
                        !filled(cell) && "flex items-center justify-center",
                      )}
                      style={{ width: `${cell.width}%` }}
                    >
                      {filled(cell) ? (
                        <PadCells
                          cells={[{ width: 100, type: cell.type, content: cell.content, align: cell.align }]}
                          context={context}
                          signatureLine={signatureLine}
                        />
                      ) : (
                        <button
                          type="button"
                          onClick={() => setEditing({ index, type: "text", content: "", align: "left" })}
                          className="flex items-center rounded-md border px-6 py-2 text-sm hover:border-[#136AFB] hover:text-[#136AFB]"
                        >
                          <Plus className="mr-1.5 h-[18px] w-[18px]" /> Click to add info
                        </button>
                      )}
                      {filled(cell) ? (
                        <span className="invisible absolute inset-0 flex items-center justify-center bg-gray-900/20 transition group-hover:visible">
                          <button
                            type="button"
                            onClick={() =>
                              setEditing({
                                index,
                                type: cell.type ?? "text",
                                content: cell.content ?? "",
                                align: cell.align ?? "left",
                              })
                            }
                            className="flex items-center gap-1.5 rounded-full bg-white/80 px-6 py-2 text-sm text-[#136AFB]"
                          >
                            <PencilLine className="h-[18px] w-[18px]" /> Click to edit info
                          </button>
                        </span>
                      ) : null}
                    </div>
                  ),
              )}
            </div>
            {total !== 100 ? (
              <p className="pt-2 text-sm text-red-500">The total width of the columns should be 100% (now {total}%)</p>
            ) : null}
          </div>
          <div className="max-w-3xl space-y-4">
            {cells.map((cell, index) => (
              <div key={index} className="flex flex-wrap items-center gap-x-4 gap-y-2">
                <GripVertical className="h-[18px] w-[18px] text-gray-400" />
                <span className="w-20 text-sm font-medium text-slate-700">Column {index + 1}</span>
                <input
                  type="range"
                  min={0}
                  max={100}
                  value={cell.width}
                  onChange={(event) => set(index, { width: Number(event.target.value) })}
                  aria-label={`Column ${index + 1} width`}
                  className="min-w-32 flex-1 accent-[#136AFB]"
                />
                <div className="flex h-10 w-24 items-center rounded-md ring-1 ring-slate-200">
                  <input
                    type="number"
                    min={0}
                    max={100}
                    value={cell.width}
                    onChange={(event) => set(index, { width: Math.min(100, Math.max(0, Number(event.target.value))) })}
                    className="w-14 border-0 bg-transparent px-2 text-sm focus:outline-none"
                  />
                  <span className="text-sm text-slate-500">%</span>
                </div>
                {cells.length > 1 ? (
                  <button
                    type="button"
                    onClick={() => onChange(cells.filter((_, i) => i !== index))}
                    aria-label="Remove column"
                    className="text-slate-400 hover:text-red-500"
                  >
                    <Trash2 className="h-4 w-4" />
                  </button>
                ) : null}
              </div>
            ))}
            <div className="flex items-center gap-4">
              {cells.length < 4 ? (
                <button
                  type="button"
                  onClick={() => onChange([...cells, { width: 0, type: "text", content: "" }])}
                  className="inline-flex items-center gap-1.5 rounded-md border border-dashed border-slate-300 px-4 py-2 text-sm text-slate-600 hover:border-[#136AFB] hover:text-[#136AFB]"
                >
                  <Plus className="h-4 w-4" /> Add column
                </button>
              ) : null}
              <button
                type="button"
                onClick={() => onChange([])}
                className="text-sm text-slate-500 underline-offset-4 hover:text-red-600 hover:underline"
              >
                Use the standard layout instead
              </button>
            </div>
          </div>
        </>
      )}

      {editing ? (
        <div
          className="fixed inset-0 z-[70] flex items-center justify-center bg-black/40 p-4"
          onClick={() => setEditing(null)}
        >
          <div className="w-full max-w-2xl rounded-md bg-white" onClick={(event) => event.stopPropagation()}>
            <div className="flex items-center justify-between border-b border-slate-200 px-5 py-3">
              <h3 className="font-semibold text-slate-800">Edit column content</h3>
              <button
                type="button"
                onClick={() => setEditing(null)}
                aria-label="Close"
                className="rounded-full p-1 text-slate-500 hover:bg-slate-100"
              >
                <X className="h-[18px] w-[18px]" />
              </button>
            </div>
            <div className="space-y-3 p-5">
              <div className="flex gap-1.5">
                {(["text", "image", "barcode"] as const).map((type) => (
                  <button
                    key={type}
                    type="button"
                    onClick={() => setEditing({ ...editing, type })}
                    className={cn(
                      "rounded-full px-3 py-1 text-xs font-medium capitalize",
                      editing.type === type ? "bg-[#136AFB] text-white" : "bg-slate-100 text-slate-600 hover:bg-slate-200",
                    )}
                  >
                    {type === "image" ? "Logo" : type}
                  </button>
                ))}
              </div>
              <div className="flex items-center gap-3 rounded-md bg-slate-50 px-3 py-2">
                {editing.type === "text" ? (
                  <div className="flex gap-1 border-r border-slate-200 pr-3">
                    {[
                      { key: "bold", icon: Bold, marker: "**" },
                      { key: "italic", icon: Italic, marker: "*" },
                      { key: "underline", icon: Underline, marker: "~" },
                    ].map(({ key, icon: Icon, marker }) => (
                      <button
                        key={key}
                        type="button"
                        aria-label={key}
                        onClick={() => wrapSelection(marker)}
                        className="rounded-md p-1.5 text-slate-600 hover:bg-slate-200"
                      >
                        <Icon className="h-3.5 w-3.5" />
                      </button>
                    ))}
                  </div>
                ) : null}
                <div className="flex gap-1">
                  {(
                    [
                      { key: "left", icon: AlignLeft },
                      { key: "center", icon: AlignCenter },
                      { key: "right", icon: AlignRight },
                    ] as const
                  ).map(({ key, icon: Icon }) => (
                    <button
                      key={key}
                      type="button"
                      aria-label={`Align ${key}`}
                      onClick={() => setEditing({ ...editing, align: key })}
                      className={cn(
                        "rounded-md p-1.5",
                        editing.align === key ? "bg-[#136AFB] text-white" : "text-slate-600 hover:bg-slate-200",
                      )}
                    >
                      <Icon className="h-3.5 w-3.5" />
                    </button>
                  ))}
                </div>
              </div>
              {editing.type === "text" ? (
                <>
                  <p className="text-xs text-slate-500">
                    One item per line. The first line prints bigger. Select some text, then click B / I / U to format just
                    that part. Placeholders are filled from your profile and the chamber details.
                  </p>
                  <textarea
                    ref={textarea}
                    autoFocus
                    rows={8}
                    value={editing.content}
                    onChange={(event) => setEditing({ ...editing, content: event.target.value })}
                    className="w-full rounded-md border border-slate-200 p-3 text-sm leading-6 focus:border-[#136AFB] focus:outline-none"
                  />
                  <div className="flex flex-wrap gap-1.5 text-xs">
                    <span className="text-slate-500">Insert:</span>
                    {tokens.map((token) => (
                      <button
                        key={token}
                        type="button"
                        onClick={() =>
                          setEditing({ ...editing, content: `${editing.content}${editing.content ? "\n" : ""}${token}` })
                        }
                        className="rounded-full bg-blue-50 px-2 py-0.5 text-[#136AFB] hover:bg-blue-100"
                      >
                        {token}
                      </button>
                    ))}
                  </div>
                </>
              ) : (
                <p className="rounded-md bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                  {editing.type === "image" ? "Your clinic logo will print here." : "The prescription barcode will print here."}
                </p>
              )}
            </div>
            <div className="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
              <button
                type="button"
                onClick={() => setEditing(null)}
                className="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700"
              >
                Cancel
              </button>
              <button
                type="button"
                onClick={() => {
                  set(editing.index, {
                    type: editing.type,
                    content: editing.type === "text" ? editing.content : null,
                    align: editing.align,
                  });
                  setEditing(null);
                }}
                className="rounded-md bg-[#136AFB] px-5 py-2 text-sm font-semibold text-white"
              >
                Save
              </button>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}
