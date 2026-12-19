"use client";

import { router, usePage } from "@inertiajs/react";
import { useEffect, useRef, useState, useTransition } from "react";
import { printTabFromUrl, printTabHref, type PrintTab } from "@/config/settings-nav";
import {
  AlignCenter,
  AlignLeft,
  AlignRight,
  FileText,
  GripVertical,
  ImagePlus,
  LoaderCircle,
  PanelBottom,
  PanelTop,
  PencilLine,
  Plus,
  Printer,
  RefreshCw,
  Trash2,
  UserRound,
  X,
} from "lucide-react";
import { toast } from "sonner";
import { saveRxPrintLayout } from "@/actions/prescriptions";
import { RichTextEditor } from "@/components/forms/rich-text-editor";
import { SettingsHeader } from "@/components/settings/settings-header";
import { sampleContent, samplePatient } from "@/lib/prescription/content";
import { cellHtml, textCell } from "@/lib/prescription/cell-text";
import { LOGO_HEIGHT, readLogo } from "@/lib/prescription/logo";
import { patientFieldsOf } from "@/lib/prescription/patient";
import { cn } from "@/lib/utils";
import type { Chamber } from "@/types/doctor";
import {
  RX_PAPERS,
  type RxCell,
  type RxPrintLayout,
  type RxSettings,
} from "@/types/prescription";
import { FOOTER_TOKENS, HEADER_TOKENS, PadCells, isCodeCell, type PadContext } from "./cells";
import { LENGTH_UNITS, toUnit, type LengthUnit } from "@/lib/prescription/units";
import { LengthField } from "./length-field";
import { MarginBox } from "./margin-box";
import { MarginPreview } from "./margin-preview";
import { PatientEditor } from "./patient-editor";
import { PrescriptionPad } from "./pad";
import { paperDims, type SheetDoctor } from "./sheet";
import { Select } from "@/components/ui/select";

type Tab = PrintTab;

const CODE_HINTS = {
  barcode: "Prints a ref that belongs to only one prescription. Scan it in the search box on All prescriptions to open the prescription.",
  qrcode: "Prints a private link. Anyone with the paper can scan it to check that the prescription is genuine.",
};

const FONT_SIZES = [8, 8.5, 9, 9.5, 10, 10.5, 11, 12];
const SAMPLE_REF = "7K4M9XQ2";
const SAMPLE_VERIFY_PATH = "/rx/00000000-0000-4000-8000-000000000000";
const MAX_BYTES = 3 * 1024 * 1024;

const toIn = (mm: number) => Math.round((mm / 25.4) * 100) / 100;
const toMm = (inches: number) => Math.min(40, Math.max(0, Math.round(inches * 25.4 * 10) / 10));

const MARGIN_PRESETS = [
  { key: "none", label: "None", mm: 0 },
  { key: "narrow", label: "Narrow", mm: 6 },
  { key: "normal", label: "Normal", mm: 12 },
  { key: "moderate", label: "Moderate", mm: 18 },
  { key: "wide", label: "Wide", mm: 25 },
] as const;

const presetFor = (margins: RxPrintLayout["margins"]) =>
  MARGIN_PRESETS.find((preset) => Object.values(margins).every((value) => value === preset.mm));

const inputClass =
  "h-11 w-full rounded-md border-0 px-3 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]";

interface PrintLayoutEditorProps {
  doctor: SheetDoctor;
  chamber: Chamber | null;
  settings: RxSettings;
}

export function PrintLayoutEditor({ doctor, chamber, settings }: PrintLayoutEditorProps) {
  const page = usePage();
  const tab = printTabFromUrl(page.url);
  const setTab = (next: Tab) => router.replace({ url: printTabHref(next), preserveScroll: true, preserveState: true });
  const [print, setPrint] = useState(settings.print);
  const [marginUnit, setMarginUnit] = useState<LengthUnit>("in");
  const [customMargins, setCustomMargins] = useState(() => !presetFor(settings.print.margins));
  const [activeMargin, setActiveMargin] = useState<"top" | "right" | "bottom" | "left" | null>(null);
  const [isPending, startTransition] = useTransition();
  const { layout } = settings;

  const set = (patch: Partial<RxPrintLayout>) => setPrint((current) => ({ ...current, ...patch }));
  const payload = (): RxPrintLayout => ({
    ...print,
    orientation: "portrait",
    patientFields: patientFieldsOf(print),
  });

  function save() {
    startTransition(async () => {
      const result = await saveRxPrintLayout(payload());
      if (result.ok) toast.success("Print setup saved");
      else toast.error(Object.values(result.fieldErrors)[0] ?? result.message);
    });
  }

  const paper = paperDims(print);
  const width = toIn(paper.width);
  const height = toIn(paper.height);
  const margins = print.margins;
  const padMode = !print.showHeader && !print.showFooter;
  const sampleVerifyUrl = `${window.location.origin}${SAMPLE_VERIFY_PATH}`;
  const context: PadContext = { doctor, chamber, number: "RX-000123", reference: SAMPLE_REF, verifyUrl: sampleVerifyUrl, dated: "17-09-2026" };

  const tabs: { key: Tab; label: string; hint: string; icon: typeof FileText }[] = [
    { key: "setup", label: "Page Setup", hint: "Paper, pad and margins", icon: FileText },
    { key: "header", label: "Header Section", hint: "Doctor and chamber details", icon: PanelTop },
    { key: "footer", label: "Footer Section", hint: "Closing text and signature", icon: PanelBottom },
    { key: "patient", label: "Patient Section", hint: "Patient fields on the page", icon: UserRound },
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

      <SettingsHeader
        actions={
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              onClick={() => window.print()}
              className="inline-flex h-9 items-center gap-2 rounded-md border border-[#136AFB] bg-white px-4 text-sm font-medium text-[#136AFB] hover:bg-blue-50"
            >
              <Printer className="h-4 w-4" /> Print test page
            </button>
            <button
              type="button"
              disabled={isPending}
              onClick={save}
              className="inline-flex h-9 items-center gap-2 rounded-md bg-[#136AFB] px-5 text-sm font-medium text-white hover:bg-[#0f57d1] disabled:opacity-40"
            >
              {isPending ? <LoaderCircle className="h-3.5 w-3.5 animate-spin" /> : null} Save
            </button>
          </div>
        }
      />

      <div className="mb-8 rounded-lg bg-white p-4 shadow sm:p-6 lg:p-8 print:hidden">
        <div role="tablist" className="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
          {tabs.map((item) => {
            const Icon = item.icon;
            const current = tab === item.key;

            return (
              <button
                key={item.key}
                type="button"
                role="tab"
                aria-selected={current}
                onClick={() => setTab(item.key)}
                className={cn(
                  "flex items-center gap-3 rounded-xl p-3 text-left ring-1 transition",
                  current ? "bg-white ring-2 ring-[#136AFB]" : "bg-white ring-slate-200 hover:ring-slate-400",
                )}
              >
                <Icon className={cn("h-6 w-6 shrink-0", current ? "text-[#136AFB]" : "text-slate-400")} strokeWidth={1.6} />
                <span className="min-w-0">
                  <span className={cn("block text-sm font-semibold", current ? "text-[#136AFB]" : "text-slate-800")}>
                    {item.label}
                  </span>
                  <span className="block truncate text-xs text-slate-500">{item.hint}</span>
                </span>
              </button>
            );
          })}
        </div>

        {tab === "setup" ? (
          <div className="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div className="xl:sticky xl:top-20 xl:h-[calc(100vh-7rem)] xl:self-start">
              <MarginPreview
                width={paper.width}
                height={paper.height}
                margins={margins}
                active={activeMargin}
                reservedTop={padMode ? print.headerSpace : undefined}
                reservedBottom={padMode ? (print.footerSpace ?? 0) : undefined}
              />
            </div>

            <div className="space-y-6">
              <section className="rounded-xl border border-slate-200 p-5">
                <h3 className="text-base font-semibold text-slate-900">Paper</h3>
                <div className="mt-4 grid gap-4 sm:grid-cols-2">
                  <Field label="Page size">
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
                  <Field label="Size in inches">
                    <div className={cn(inputClass, "flex items-center bg-slate-50 tabular-nums text-slate-700")}>
                      {width} × {height} in
                    </div>
                  </Field>
                </div>
              </section>

              <section className="rounded-xl border border-slate-200 p-5">
                <h3 className="text-base font-semibold text-slate-900">Printing on</h3>
                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                  {[
                    {
                      pad: false,
                      title: "Blank paper",
                      text: "Docora prints them for you",
                    },
                    {
                      pad: true,
                      title: "Own prescription pad",
                      text: "Header and footer pre-printed",
                    },
                  ].map((option) => (
                    <button
                      key={option.title}
                      type="button"
                      aria-pressed={padMode === option.pad}
                      onClick={() => set({ showHeader: !option.pad, showFooter: !option.pad })}
                      className={cn(
                        "rounded-lg p-4 text-left ring-1 transition",
                        padMode === option.pad ? "ring-2 ring-[#136AFB]" : "ring-slate-200 hover:ring-slate-400",
                      )}
                    >
                      <span className={cn("block text-sm font-semibold", padMode === option.pad ? "text-[#136AFB]" : "text-slate-800")}>
                        {option.title}
                      </span>
                      <span className="mt-1 block truncate text-sm text-slate-500">{option.text}</span>
                    </button>
                  ))}
                </div>
                {padMode ? (
                  <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    <SpaceInput
                      label="Space left for your pad's header"
                      mm={print.headerSpace}
                      onChange={(headerSpace) => set({ headerSpace })}
                    />
                    <SpaceInput
                      label="Space left for your pad's footer"
                      mm={print.footerSpace ?? 0}
                      onChange={(footerSpace) => set({ footerSpace })}
                    />
                  </div>
                ) : null}
              </section>

              <section className="rounded-xl border border-slate-200 p-5">
                <div className="flex items-center justify-between gap-4">
                  <h3 className="text-base font-semibold text-slate-900">Margins</h3>
                  <div className="w-28">
                    <Select bare value={marginUnit} onChange={(event) => setMarginUnit(event.target.value as LengthUnit)} className={inputClass} aria-label="Margin unit">
                      {LENGTH_UNITS.map((item) => (
                        <option key={item.key} value={item.key}>
                          {item.label}
                        </option>
                      ))}
                    </Select>
                  </div>
                </div>
                <div className="mt-4 grid gap-6 lg:grid-cols-[35fr_65fr]">
                  <div role="radiogroup" aria-label="Margin size" className="space-y-2">
                    {[{ key: "custom", label: "Custom", mm: null }, ...MARGIN_PRESETS].map((option) => {
                      const custom = option.key === "custom";
                      const selected = custom ? customMargins || !presetFor(margins) : !customMargins && presetFor(margins)?.key === option.key;

                      return (
                        <button
                          key={option.key}
                          type="button"
                          role="radio"
                          aria-checked={selected}
                          onClick={() => {
                            if (custom || option.mm === null) {
                              setCustomMargins(true);
                              return;
                            }
                            setCustomMargins(false);
                            set({ margins: { top: option.mm, right: option.mm, bottom: option.mm, left: option.mm } });
                          }}
                          className={cn(
                            "flex w-full items-center justify-between gap-3 rounded-lg px-4 py-3 text-left text-sm ring-1 transition",
                            selected ? "ring-2 ring-[#136AFB]" : "ring-slate-200 hover:ring-slate-400",
                          )}
                        >
                          <span className={cn("font-medium", selected ? "text-[#136AFB]" : "text-slate-800")}>{option.label}</span>
                          <span className="text-xs tabular-nums text-slate-500">
                            {option.mm === null ? "Each side" : `${toUnit(option.mm / 25.4, marginUnit)} ${marginUnit}`}
                          </span>
                        </button>
                      );
                    })}
                  </div>

                  <MarginBox
                    paperWidth={paper.width}
                    paperHeight={paper.height}
                    margins={margins}
                    unit={marginUnit}
                    active={activeMargin}
                    onFocus={setActiveMargin}
                    onBlur={() => setActiveMargin(null)}
                    onChange={(side, inches) => {
                      setCustomMargins(true);
                      set({ margins: { ...margins, [side]: toMm(inches ?? 0) } });
                    }}
                  />
                </div>
              </section>

              <section className="rounded-xl border border-slate-200 p-5">
                <h3 className="text-base font-semibold text-slate-900">Text</h3>
                <div className="mt-4 max-w-xs">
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
              </section>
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
              <div className="mt-4 max-w-sm">
                <SpaceInput label="Blank space" mm={print.headerSpace} onChange={(headerSpace) => set({ headerSpace })} />
              </div>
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

                {tab === "patient" ? <PatientEditor print={print} onChange={set} /> : null}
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
          reference={SAMPLE_REF}
          verifyUrl={sampleVerifyUrl}
          content={sampleContent()}
        />
      </div>
    </div>
  );
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <label className="block text-sm font-medium text-slate-700">
      {label}
      <div className="mt-1.5">{children}</div>
    </label>
  );
}

const SPACE_UNITS = [
  { key: "in", label: "Inch", perMm: 1 / 25.4, digits: 2 },
  { key: "cm", label: "cm", perMm: 1 / 10, digits: 1 },
  { key: "mm", label: "mm", perMm: 1, digits: 0 },
  { key: "px", label: "px", perMm: 96 / 25.4, digits: 0 },
] as const;

type SpaceUnit = (typeof SPACE_UNITS)[number]["key"];

const MAX_SPACE_MM = 80;

function SpaceInput({ label, mm, onChange }: { label: string; mm: number; onChange: (mm: number) => void }) {
  const [unit, setUnit] = useState<SpaceUnit>("in");
  const definition = SPACE_UNITS.find((item) => item.key === unit) ?? SPACE_UNITS[0];
  const shown = (value: number) => String(Number((value * definition.perMm).toFixed(definition.digits)));
  const [text, setText] = useState(() => shown(mm));
  const typing = useRef(false);

  useEffect(() => {
    if (!typing.current) setText(shown(mm));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [mm, unit]);

  return (
    <div>
      <label htmlFor={`space-${label}`} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      <div className="mt-1.5 flex gap-2">
        <input
          id={`space-${label}`}
          type="number"
          min={0}
          step={definition.digits === 0 ? 1 : 0.1}
          value={text}
          onFocus={() => (typing.current = true)}
          onBlur={() => {
            typing.current = false;
            setText(shown(mm));
          }}
          onChange={(event) => {
            setText(event.target.value);
            const value = Number(event.target.value);
            if (Number.isFinite(value)) onChange(Math.round(Math.min(MAX_SPACE_MM, Math.max(0, value / definition.perMm)) * 10) / 10);
          }}
          className={cn(inputClass, "min-w-0 flex-1")}
        />
        <div className="w-24 shrink-0">
          <Select bare value={unit} onChange={(event) => setUnit(event.target.value as SpaceUnit)} className={inputClass} aria-label="Unit">
            {SPACE_UNITS.map((item) => (
              <option key={item.key} value={item.key}>
                {item.label}
              </option>
            ))}
          </Select>
        </div>
      </div>
      <p className="mt-1 text-xs text-slate-500">Up to {shown(MAX_SPACE_MM)} {unit}</p>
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

function LogoPicker({
  value,
  height,
  onChange,
  onHeight,
}: {
  value: string | null;
  height: number;
  onChange: (value: string | null) => void;
  onHeight: (height: number) => void;
}) {
  const input = useRef<HTMLInputElement>(null);

  async function choose(file: File) {
    try {
      onChange(await readLogo(file));
    } catch (error) {
      toast.error(error instanceof Error ? error.message : "This file could not be read as an image");
    }
  }

  return (
    <div className="space-y-3">
      {value ? (
        <>
          <div className="flex min-h-32 items-center justify-center rounded-md border border-slate-200 bg-white p-4">
            <img src={value} alt="Logo preview" style={{ maxWidth: "100%", maxHeight: `${height}mm` }} />
          </div>
          <label className="flex items-center gap-3 text-sm text-slate-600">
            Height
            <input
              type="range"
              min={LOGO_HEIGHT.min}
              max={LOGO_HEIGHT.max}
              value={height}
              onChange={(event) => onHeight(Number(event.target.value))}
              className="flex-1 accent-[#136AFB]"
            />
            <span className="w-14 text-right tabular-nums">{height} mm</span>
          </label>
          <div className="flex items-center gap-4">
            <button
              type="button"
              onClick={() => input.current?.click()}
              className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:border-[#136AFB] hover:text-[#136AFB]"
            >
              <RefreshCw className="h-4 w-4" /> Replace logo
            </button>
            <button
              type="button"
              onClick={() => onChange(null)}
              className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-red-600"
            >
              <Trash2 className="h-4 w-4" /> Remove
            </button>
          </div>
        </>
      ) : (
        <button
          type="button"
          onClick={() => input.current?.click()}
          className="flex w-full flex-col items-center gap-2 rounded-md border border-dashed border-slate-300 px-4 py-10 text-sm text-slate-500 hover:border-[#136AFB] hover:text-[#136AFB]"
        >
          <ImagePlus className="h-[22px] w-[22px]" />
          Choose your logo (PNG, JPG, WEBP or SVG)
        </button>
      )}
      <input
        ref={input}
        type="file"
        accept="image/png,image/jpeg,image/webp,image/svg+xml,.svg"
        className="hidden"
        onChange={(event) => {
          const file = event.target.files?.[0];
          event.target.value = "";
          if (file) void choose(file);
        }}
      />
    </div>
  );
}

interface Editing {
  index: number;
  type: NonNullable<RxCell["type"]>;
  html: string;
  image: string | null;
  imageHeight: number;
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
  const total = cells.reduce((sum, cell) => sum + cell.width, 0);
  const set = (index: number, patch: Partial<RxCell>) =>
    onChange(cells.map((cell, i) => (i === index ? { ...cell, ...patch } : cell)));
  const filled = (cell: RxCell) => (cell.type ?? "text") !== "text" || !!cell.content;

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
                      style={{ width: `${cell.width}%`, minWidth: isCodeCell(cell) ? "max-content" : undefined }}
                    >
                      {filled(cell) ? (
                        <PadCells
                          cells={[{ ...cell, width: 100 }]}
                          context={context}
                          signatureLine={signatureLine}
                        />
                      ) : (
                        <button
                          type="button"
                          onClick={() => setEditing({ index, type: "text", html: "", image: null, imageHeight: LOGO_HEIGHT.initial, align: "left" })}
                          className="flex items-center rounded-md border px-6 py-2 text-sm hover:border-[#136AFB] hover:text-[#136AFB]"
                        >
                          <Plus className="mr-1.5 h-[18px] w-[18px]" /> Click to add info
                        </button>
                      )}
                      {filled(cell) ? (
                        <span className="invisible absolute inset-0 flex items-center justify-center bg-black/20 transition group-hover:visible">
                          <button
                            type="button"
                            onClick={() =>
                              setEditing({
                                index,
                                type: cell.type ?? "text",
                                html: cellHtml(cell),
                                image: cell.image ?? null,
                                imageHeight: cell.imageHeight ?? LOGO_HEIGHT.initial,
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
          <div className="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-md bg-white" onClick={(event) => event.stopPropagation()}>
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
                {(["text", "image", "barcode", "qrcode"] as const).map((type) => (
                  <button
                    key={type}
                    type="button"
                    onClick={() => setEditing({ ...editing, type })}
                    className={cn(
                      "rounded-full px-3 py-1 text-xs font-medium capitalize",
                      editing.type === type ? "bg-[#136AFB] text-white" : "bg-slate-100 text-slate-600 hover:bg-slate-200",
                    )}
                  >
                    {{ text: "Text", image: "Logo", barcode: "Barcode", qrcode: "QR code" }[type]}
                  </button>
                ))}
              </div>
              {editing.type === "text" ? (
                <>
                  <p className="text-xs text-slate-500">
                    Each line prints with the heading, paragraph and alignment you give it. Placeholders are filled from your
                    profile and the chamber details.
                  </p>
                  <RichTextEditor
                    label="Column content"
                    variant="inline"
                    value={editing.html}
                    onChange={(html) => setEditing((current) => (current ? { ...current, html } : current))}
                    placeholders={tokens}
                  />
                </>
              ) : (
                <>
                  <div className="flex items-center gap-3 rounded-md bg-slate-50 px-3 py-2">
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
                  {editing.type === "image" ? (
                    <LogoPicker
                      value={editing.image}
                      height={editing.imageHeight}
                      onChange={(image) => setEditing((current) => (current ? { ...current, image } : current))}
                      onHeight={(imageHeight) => setEditing({ ...editing, imageHeight })}
                    />
                  ) : (
                    <p className="rounded-md bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">{CODE_HINTS[editing.type]}</p>
                  )}
                </>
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
                  set(
                    editing.index,
                    editing.type === "text"
                      ? { ...textCell(editing.html), image: null }
                      : {
                          type: editing.type,
                          content: null,
                          html: null,
                          image: editing.type === "image" ? editing.image : null,
                          imageHeight: editing.imageHeight,
                          align: editing.align,
                        },
                  );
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
