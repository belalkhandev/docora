"use client";

import { useEffect, useRef, useState, type PointerEvent as ReactPointerEvent, type ReactNode } from "react";
import { useRouter } from "next/navigation";
import {
  ArrowDown,
  ArrowLeftRight,
  ArrowUp,
  Bold,
  Check,
  Italic,
  Minus,
  Plus,
  RotateCcw,
  Trash2,
  Underline,
  X,
} from "lucide-react";
import { toast } from "sonner";
import { saveRxLayout, saveRxPrintLayout } from "@/actions/prescriptions";
import { RX_STEP_TRACKS, RxStepLine } from "@/components/prescription/step-line";
import { SettingsHeader } from "@/components/settings/settings-header";
import {
  canAddCustomSection,
  countCustomItems,
  createCustomItem,
  customSampleLines,
  insertBeforeSignature,
  isCustomKey,
  itemsToSections,
  layoutToItems,
  validateSectionTitles,
  DEFAULT_CUSTOM_TITLE,
  type EditorItem,
  type EditorItemKey,
} from "@/lib/prescription/custom-sections";
import { DEFAULT_SECTION_STYLE, createDefaultRxSettings } from "@/lib/prescription/defaults";
import { DEFAULT_MEDICINE_OPTIONS, genericStyle, medicineMarker, medicineOptions } from "@/lib/prescription/medicine-options";
import { cn } from "@/lib/utils";
import type { Chamber } from "@/types/doctor";
import {
  RX_CUSTOM_TITLE_MAX,
  RX_MAX_CUSTOM_SECTIONS,
  type RxBullet,
  type RxBuiltinSectionKey,
  type RxCustomOptions,
  type RxMedicineOptions,
  type RxPrintLayout,
  type RxSectionPart,
  type RxSectionStyle,
  type RxSettings,
} from "@/types/prescription";
import { useAnchoredPanel, useOutside, type PanelOffset } from "./editor/ui";
import { formatPadDate, type PadContext } from "./cells";
import { ScreenHeader } from "./screen";
import { LENGTH_UNITS, toUnit, type LengthUnit } from "@/lib/prescription/units";
import { MAX_SECTION_SPACE, SECTION_SIDES, sectionMargin, spaceOf, spacingStyle, withSpace } from "@/lib/prescription/section-spacing";
import { LengthField } from "./length-field";
import { MUTED, isOwnPad, paperDims, type SheetDoctor } from "./sheet";
import { SpaceInput } from "./space-input";
import { Select } from "@/components/ui/select";
import { Switch } from "@/components/ui/switch";

type Column = 0 | 1;
type ItemKey = EditorItemKey;
type Item = EditorItem;
type Editing = { key: ItemKey; part: RxSectionPart | "height" };

const NAMES: Record<RxBuiltinSectionKey | "signature", string> = {
  complaints: "Chief Complaints",
  history: "History",
  examinations: "On Examination",
  diagnoses: "Diagnosis",
  investigations: "Investigations",
  medicines: "Medicine (Rx)",
  advices: "Advice",
  followUp: "Follow Up",
  referred: "Referred",
  specialNote: "Special Note",
  signature: "Signature",
};

const builtinName = (key: string) => NAMES[key as keyof typeof NAMES] ?? key;

const itemName = (item: Item) => (isCustomKey(item.key) ? item.title.trim() || DEFAULT_CUSTOM_TITLE : builtinName(item.key));

const sample: Partial<Record<ItemKey, ReactNode>> = {
  complaints: (
    <>
      <li>Fever - 3 days</li>
      <li>Headache - 2 days</li>
      <li>Body ache</li>
    </>
  ),
  history: (
    <>
      <li>
        <span className="text-red-600">Allergy:</span> Amoxicillin
      </li>
      <li>Type 2 diabetes mellitus</li>
    </>
  ),
  examinations: (
    <>
      <li>BP: 130/85 mmHg</li>
      <li>Pulse: 88 b/min</li>
      <li>Temp: 101 °F</li>
    </>
  ),
  diagnoses: <li>Viral fever (provisional)</li>,
  investigations: (
    <>
      <li>CBC</li>
      <li>Dengue NS1</li>
      <li>Urine R/M/E</li>
    </>
  ),
  advices: (
    <>
      <li>Take plenty of rest</li>
      <li>Drink plenty of water</li>
    </>
  ),
  followUp: <li>After 7 days - come with reports</li>,
  referred: <li>Dr. Anwar Hossain (Cardiology) - for ECHO review</li>,
  specialNote: <li>Avoid heavy lifting for two weeks</li>,
};

const bulletClass: Record<RxBullet, string> = { dot: "list-disc", number: "list-decimal", none: "list-none pl-0" };

const UNITS: Record<string, { factor: number; step: number; decimals: number }> = {
  "%": { factor: 0, step: 1, decimals: 0 },
  in: { factor: 1, step: 0.05, decimals: 2 },
  cm: { factor: 2.54, step: 0.1, decimals: 2 },
  px: { factor: 96, step: 4, decimals: 0 },
};

const MIN_WIDTH = 20;
const MAX_WIDTH = 60;

interface LayoutEditorProps {
  doctor: SheetDoctor;
  chamber: Chamber | null;
  settings: RxSettings;
}

export function LayoutEditor({ doctor, chamber, settings }: LayoutEditorProps) {
  const router = useRouter();
  const { layout, print } = settings;
  const [items, setItems] = useState(() => layoutToItems(layout, print.showSignature));
  const [leftWidth, setLeftWidth] = useState(layout.leftWidth);
  const [signatureLine, setSignatureLine] = useState(layout.signatureLine);
  const [separator, setSeparator] = useState(layout.divider);
  const [pad, setPad] = useState(() => ({
    own: isOwnPad(print),
    showFooter: print.showFooter,
    headerSpace: print.headerSpace,
    footerSpace: print.footerSpace ?? 0,
  }));
  const [selected, setSelected] = useState<ItemKey | null>(null);
  const [fresh, setFresh] = useState<ItemKey | null>(null);
  const [unit, setUnit] = useState("%");
  const [heightUnit, setHeightUnit] = useState<LengthUnit>("in");
  const [editing, setEditing] = useState<Editing | null>(null);
  const [saving, setSaving] = useState(false);
  const paper = useRef<HTMLDivElement>(null);
  const dragging = useRef(false);
  const initial = useRef(layoutToItems(layout, print.showSignature));

  const padPrint: RxPrintLayout = {
    ...print,
    showHeader: !pad.own,
    showFooter: pad.showFooter,
    headerSpace: pad.headerSpace,
    footerSpace: pad.footerSpace,
  };
  const body = items.filter((item) => item.key !== "signature");
  const signature = items.find((item) => item.key === "signature");
  const twoColumns = body.some((item) => item.column === 0) && body.some((item) => item.column === 1);
  const titleErrors = validateSectionTitles(body, builtinName);
  const canAdd = canAddCustomSection(items);

  function addCustomSection() {
    if (!canAdd) return;
    const visibleIn = (index: Column) => body.filter((item) => item.column === index && item.visible).length;
    const column: Column = twoColumns && visibleIn(1) < visibleIn(0) ? 1 : 0;
    const created = createCustomItem(items, column, builtinName);
    setItems((list) => insertBeforeSignature(list, created));
    setSelected(created.key);
    setFresh(created.key);
  }

  const select = (key: ItemKey | null) => {
    setSelected(key);
    setEditing(null);
    setFresh(null);
  };

  function removeSection(key: ItemKey) {
    setItems((list) => list.filter((item) => item.key !== key));
    select(null);
  }

  async function save() {
    if (saving) return;
    const invalid = body.find((item) => titleErrors[item.key]);
    if (invalid) {
      select(invalid.key);
      toast.error(titleErrors[invalid.key]);
      return;
    }

    setSaving(true);
    const sections = itemsToSections(items, builtinName);
    const [layoutResult, printResult] = await Promise.all([
      saveRxLayout({ sections, leftWidth, divider: separator, signatureLine }),
      saveRxPrintLayout({ ...padPrint, showSignature: signature?.visible ?? true }),
    ]);
    setSaving(false);

    if (layoutResult.ok && printResult.ok) {
      toast.success("Layout saved");
      router.refresh();
    } else {
      toast.error(
        (!layoutResult.ok && (Object.values(layoutResult.fieldErrors)[0] ?? layoutResult.message)) ||
          (!printResult.ok && (Object.values(printResult.fieldErrors)[0] ?? printResult.message)) ||
          "Could not save the layout",
      );
    }
  }

  function reset() {
    const defaults = createDefaultRxSettings();
    setItems(layoutToItems(defaults.layout, defaults.print.showSignature));
    setLeftWidth(defaults.layout.leftWidth);
    setSeparator(defaults.layout.divider);
    setSignatureLine(defaults.layout.signatureLine);
    setSelected(null);
    setFresh(null);
  }

  const handlers = useRef({ save, reset });
  useEffect(() => {
    handlers.current = { save, reset };
  });

  useEffect(() => {
    const onMove = (event: PointerEvent) => {
      if (!dragging.current || !paper.current) return;
      const rect = paper.current.getBoundingClientRect();
      const percent = ((event.clientX - rect.left) / rect.width) * 100;
      setLeftWidth(Math.round(Math.min(MAX_WIDTH, Math.max(MIN_WIDTH, percent))));
    };
    const onUp = () => {
      dragging.current = false;
    };
    window.addEventListener("pointermove", onMove);
    window.addEventListener("pointerup", onUp);

    return () => {
      window.removeEventListener("pointermove", onMove);
      window.removeEventListener("pointerup", onUp);
    };
  }, []);

  const dims = paperDims(print);
  const pageWidthIn = (dims.width - print.margins.left - print.margins.right) / 25.4;
  const context: PadContext = { doctor, chamber, number: null, reference: null, verifyUrl: null, dated: formatPadDate(new Date().toISOString().slice(0, 10)) };

  const update = (key: ItemKey, patch: Partial<Item>) =>
    setItems((list) => list.map((item) => (item.key === key ? { ...item, ...patch } : item)));
  const updateStyle = (key: ItemKey, patch: Partial<RxSectionStyle>) =>
    setItems((list) => list.map((item) => (item.key === key ? { ...item, style: { ...item.style, ...patch } } : item)));

  const move = (key: ItemKey, delta: number) =>
    setItems((list) => {
      const section = list.find((item) => item.key === key);
      if (!section) return list;
      const same = list.filter((item) => item.column === section.column && item.key !== "signature");
      const index = same.findIndex((item) => item.key === key);
      const target = same[index + delta];
      if (!target) return list;
      const a = list.findIndex((item) => item.key === key);
      const b = list.findIndex((item) => item.key === target.key);
      const next = [...list];
      [next[a], next[b]] = [next[b], next[a]];

      return next;
    });

  const column = (index: Column) => {
    const list = items.filter((item) => (twoColumns ? item.column === index : index === 0) && item.visible);
    return [...list.filter((item) => item.key !== "signature"), ...list.filter((item) => item.key === "signature")];
  };
  const setColumnWidth = (percent: number) =>
    setLeftWidth(Math.round(Math.min(MAX_WIDTH, Math.max(MIN_WIDTH, percent))));

  return (
    <div>
      <SettingsHeader
        actions={
          <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
            <button
              type="button"
              onClick={() => handlers.current.reset()}
              className="text-sm text-slate-600 underline-offset-4 hover:text-red-600 hover:underline"
            >
              Reset layout
            </button>
            <button
              type="button"
              disabled={saving}
              onClick={() => void handlers.current.save()}
              className="inline-flex h-9 items-center rounded-md bg-[#136AFB] px-5 text-sm font-medium text-white hover:bg-[#0f57d1] disabled:opacity-40"
            >
              Save
            </button>
          </div>
        }
      />

      <div className="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
        <div className="overflow-x-auto rounded-2xl bg-white p-3 ring-1 ring-gray-100 sm:p-6 lg:p-8">
          <div className="min-w-[560px] select-none">
            <div className="rounded-md border border-dashed border-slate-200 px-5 py-4">
              <ScreenHeader doctor={doctor} chamber={chamber} print={padPrint} context={context} />
              <p className="mt-3 border-t border-dashed border-slate-200 pt-2 text-[10px] uppercase tracking-[0.08em] text-slate-300">
                {pad.own ? "Printed on your own pad" : "Letterhead - change it from your print layout"}
              </p>
            </div>

            <div
              className={cn(
                "mt-4 flex flex-wrap gap-x-8 gap-y-1 border-y py-2 text-xs text-slate-600",
                separator ? "border-slate-300" : "border-slate-200",
              )}
            >
              {[
                ["Name", "Abdul Karim"],
                ["Age", "52"],
                ["Gender", "Male"],
                ["Weight", "72 kg"],
                ["Date", formatPadDate(new Date().toISOString().slice(0, 10))],
              ].map(([field, value]) => (
                <span key={field}>
                  <span className="text-slate-400">{field}:</span> {value}
                </span>
              ))}
            </div>

            <div ref={paper} className="relative mt-5 flex min-h-[44rem]">
              {(twoColumns ? ([0, 1] as Column[]) : ([0] as Column[])).map((index) => (
                <div
                  key={index}
                  className={cn(
                    "flex flex-col",
                    index === 0 && twoColumns ? "pr-5" : "flex-1",
                    index === 1 && "pl-5",
                    index === 0 && twoColumns && separator && "border-r border-slate-300",
                  )}
                  style={index === 0 && twoColumns ? { width: `${leftWidth}%` } : undefined}
                >
                  {column(index).map((section) => (
                    <SectionBlock
                      key={section.key}
                      section={section}
                      height={pad.own ? section.height : null}
                      heightUnit={heightUnit}
                      editing={editing?.key === section.key ? editing.part : null}
                      dimmed={editing !== null && editing.key !== section.key}
                      onHeight={pad.own && section.key !== "signature" ? (height) => update(section.key, { height }) : undefined}
                      onEditing={(part) => setEditing(part ? { key: section.key, part } : null)}
                      signatureLine={signatureLine}
                      active={selected === section.key}
                      onSelect={() => select(section.key)}
                      onUp={() => move(section.key, -1)}
                      onDown={() => move(section.key, 1)}
                      onSwap={
                        twoColumns && section.key !== "signature"
                          ? () => update(section.key, { column: section.column === 0 ? 1 : 0 })
                          : undefined
                      }
                    >
                      {selected === section.key && section.key !== "signature" ? (
                        <Inspector
                          section={section}
                          offset={{ align: "beside", x: 12 }}
                          ownPad={pad.own}
                          unit={heightUnit}
                          onUnit={setHeightUnit}
                          onHeight={(height) => update(section.key, { height })}
                          onEditing={(part) => setEditing(part ? { key: section.key, part } : null)}
                          error={titleErrors[section.key]}
                          focusName={fresh === section.key}
                          onTitle={(patch) => update(section.key, patch)}
                          onRemove={isCustomKey(section.key) ? () => removeSection(section.key) : undefined}
                          onStyle={(patch) => updateStyle(section.key, patch)}
                          onResetStyle={() =>
                            update(section.key, {
                              height: initial.current.find((item) => item.key === section.key)?.height ?? null,
                              ...(section.key === "medicines"
                                ? { medicine: initial.current.find((item) => item.key === section.key)?.medicine ?? medicineOptions() }
                                : {}),
                              style:
                                initial.current.find((item) => item.key === section.key)?.style ?? DEFAULT_SECTION_STYLE,
                            })
                          }
                          onClose={() => select(null)}
                        />
                      ) : null}
                    </SectionBlock>
                  ))}
                  {column(index).length === 0 ? (
                    <p className="py-10 text-center text-xs text-slate-300">No section in this column</p>
                  ) : null}
                </div>
              ))}
              {twoColumns ? (
                <span
                  onPointerDown={() => {
                    dragging.current = true;
                  }}
                  title="Drag to resize the columns"
                  className="group absolute top-0 h-full w-4 -translate-x-1/2 cursor-col-resize touch-none"
                  style={{ left: `${leftWidth}%` }}
                >
                  <span className="absolute left-1/2 top-1/2 h-10 w-0.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-slate-200 transition group-hover:bg-[#136AFB]" />
                </span>
              ) : null}
            </div>
          </div>
        </div>

        <div className="flex flex-col gap-4">
          <div className="rounded-2xl bg-white p-4 ring-1 ring-gray-100">
            <div className="mb-2 flex items-center justify-between">
              <p className="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500">Sections</p>
              <span className="text-[11px] text-slate-400">
                {countCustomItems(items)}/{RX_MAX_CUSTOM_SECTIONS} custom
              </span>
            </div>
            <p className="mb-2 text-xs text-slate-500">Click a section to change its height, padding, margin, title and content.</p>
            <div className="-mx-1 flex flex-col">
              {items.map((section) => (
                <div
                  key={section.key}
                  className={cn(
                    "flex items-center gap-2.5 rounded-md px-2 py-1.5 transition",
                    selected === section.key ? "bg-blue-50" : "hover:bg-slate-50",
                  )}
                >
                  <Checkbox
                    checked={section.visible}
                    onChange={(value) => update(section.key, { visible: value })}
                    title={section.visible ? "Hide from prescription" : "Show on prescription"}
                  />
                  <button
                    type="button"
                    onClick={() => select(section.key)}
                    className={cn("flex-1 truncate text-left text-sm", section.visible ? "text-slate-800" : "text-slate-400")}
                  >
                    {itemName(section)}
                  </button>
                  {titleErrors[section.key] ? (
                    <span className="shrink-0 text-[10px] font-semibold text-red-600" title={titleErrors[section.key]}>
                      !
                    </span>
                  ) : null}
                  {!section.print && section.key !== "signature" ? (
                    <span className="shrink-0 text-[10px] text-slate-400">No print</span>
                  ) : null}
                  {twoColumns ? (
                    <span className="shrink-0 rounded bg-slate-100 px-1.5 text-[10px] font-semibold text-slate-500">
                      {section.column === 0 ? "L" : "R"}
                    </span>
                  ) : null}
                </div>
              ))}
            </div>
            <button
              type="button"
              onClick={addCustomSection}
              disabled={!canAdd}
              className="mt-3 inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-md border border-dashed border-[#136AFB] text-xs font-medium text-[#136AFB] hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40"
            >
              <Plus className="h-[13px] w-[13px]" /> Add custom section
            </button>
          </div>

          <div className="rounded-2xl bg-white p-4 ring-1 ring-gray-100">
            <p className="mb-2 text-xs font-semibold uppercase tracking-[0.08em] text-slate-500">Printing on</p>
            <div className="grid grid-cols-2 gap-1 rounded-md bg-slate-100 p-1">
              {[
                { own: false, label: "Blank paper" },
                { own: true, label: "Own pad" },
              ].map((option) => (
                <button
                  key={option.label}
                  type="button"
                  aria-pressed={pad.own === option.own}
                  onClick={() => setPad((current) => ({ ...current, own: option.own, showFooter: !option.own }))}
                  className={cn(
                    "h-8 rounded text-xs font-medium transition",
                    pad.own === option.own ? "bg-white text-[#136AFB] shadow-sm" : "text-slate-600 hover:text-slate-900",
                  )}
                >
                  {option.label}
                </button>
              ))}
            </div>
            {pad.own ? (
              <div className="mt-4 space-y-4">
                <SpaceInput label="Header height" mm={pad.headerSpace} onChange={(headerSpace) => setPad((current) => ({ ...current, headerSpace }))} />
                {pad.showFooter ? null : (
                  <SpaceInput label="Footer height" mm={pad.footerSpace} onChange={(footerSpace) => setPad((current) => ({ ...current, footerSpace }))} />
                )}
              </div>
            ) : (
              <p className="mt-3 text-xs text-slate-500">Docora prints the header and footer, and each section takes the space its text needs.</p>
            )}
          </div>

          <div className="rounded-2xl bg-white p-4 ring-1 ring-gray-100">
            <p className="mb-2 text-xs font-semibold uppercase tracking-[0.08em] text-slate-500">Page</p>
            {twoColumns ? (
              <>
                <div className="flex items-center justify-between text-xs text-slate-600">
                  <span>Column width</span>
                  <Select bare
                    value={unit}
                    onChange={(event) => setUnit(event.target.value)}
                    aria-label="Width unit"
                    className="h-7 rounded-sm border border-gray-200 px-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none"
                  >
                    {Object.keys(UNITS).map((value) => (
                      <option key={value} value={value}>
                        {value}
                      </option>
                    ))}
                  </Select>
                </div>
                <div className="mt-2 grid grid-cols-2 gap-2">
                  <WidthInput label="Left" percent={leftWidth} unit={unit} pageWidthIn={pageWidthIn} onPercent={setColumnWidth} />
                  <WidthInput
                    label="Right"
                    percent={100 - leftWidth}
                    unit={unit}
                    pageWidthIn={pageWidthIn}
                    onPercent={(value) => setColumnWidth(100 - value)}
                  />
                </div>
                <input
                  type="range"
                  min={MIN_WIDTH}
                  max={MAX_WIDTH}
                  value={leftWidth}
                  onChange={(event) => setLeftWidth(Number(event.target.value))}
                  aria-label="Left column width"
                  className="mt-3 w-full accent-[#136AFB]"
                />
              </>
            ) : (
              <p className="text-xs text-slate-500">This pad prints in one column.</p>
            )}
            <div className="mt-3 flex flex-col gap-2">
              {twoColumns ? <Toggle label="Line between columns" value={separator} onChange={setSeparator} /> : null}
              <Toggle label="Rule above the signature" value={signatureLine} onChange={setSignatureLine} />
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

const MIN_SECTION_MM = 5;
const MAX_SECTION_MM = 250;
const DEFAULT_HEIGHT_MM = 38.1;
const PX_PER_MM = 96 / 25.4;

const PARTS: { key: RxSectionPart; label: string }[] = [
  { key: "section", label: "Section" },
  { key: "title", label: "Title" },
  { key: "content", label: "Content" },
];

function SpacingFields({
  style,
  part,
  unit,
  onChange,
  onEditing,
}: {
  style: RxSectionStyle;
  part: RxSectionPart;
  unit: LengthUnit;
  onChange: (style: RxSectionStyle) => void;
  onEditing: (part: RxSectionPart | null) => void;
}) {
  const label = PARTS.find((item) => item.key === part)?.label;

  return (
    <div className="space-y-3" onFocus={() => onEditing(part)} onBlur={() => onEditing(null)}>
      {(["padding", "margin"] as const).map((group) => (
        <div key={group}>
          <p className="flex items-center gap-1.5 text-sm text-slate-700">
            <span aria-hidden="true" className={cn("h-2.5 w-2.5 rounded-sm", group === "padding" ? "bg-emerald-300" : "bg-amber-300")} />
            {group === "padding" ? "Padding" : "Margin"}
          </p>
          <div className="mt-1 grid grid-cols-4 gap-1.5">
            {SECTION_SIDES.map((side) => {
              const own = spaceOf(style, part, group, side);
              const normal = part === "section" && group === "margin" ? sectionMargin(style, side) || null : null;
              const automatic = part !== "section" && (side === "top" || side === "bottom");

              return (
                <label key={side} className="block text-[11px] capitalize text-slate-500">
                  {side}
                  <LengthField
                    value={own ?? normal}
                    onChange={(inches) => onChange(withSpace(style, part, group, side, inches))}
                    unit={unit}
                    max={MAX_SECTION_SPACE}
                    placeholder={automatic ? "Auto" : "0"}
                    ariaLabel={`${label} ${group} ${side}`}
                    allowEmpty
                    className={cn("mt-0.5 normal-case", smallField)}
                  />
                </label>
              );
            })}
          </div>
        </div>
      ))}
    </div>
  );
}

const smallField =
  "[&_input]:h-8! [&_input]:px-2! [&_input]:pr-5! [&_input]:text-xs! [&_input]:[appearance:textfield] [&_input::-webkit-inner-spin-button]:appearance-none [&>span]:right-1.5!";

function PartBox({ style, part, active, className, children }: { style: RxSectionStyle; part: RxSectionPart; active: boolean; className?: string; children: ReactNode }) {
  return (
    <div className={cn("flow-root", active && "bg-amber-300/50", className)}>
      <div
        className="flow-root"
        style={{ ...spacingStyle(style, part), ...(active ? { background: "linear-gradient(#fff, #fff) content-box, #a7f3d0" } : {}) }}
      >
        {children}
      </div>
    </div>
  );
}

function Checkbox({
  checked,
  onChange,
  title,
}: {
  checked: boolean;
  onChange: (checked: boolean) => void;
  title?: string;
}) {
  return (
    <label title={title} className="flex shrink-0 cursor-pointer items-center">
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="peer sr-only" />
      <span className="flex h-[17px] w-[17px] items-center justify-center rounded-[5px] border border-slate-300 bg-white text-transparent transition peer-checked:border-[#136AFB] peer-checked:bg-[#136AFB] peer-checked:text-white peer-hover:border-slate-400 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-100">
        <Check className="h-3 w-3" strokeWidth={3} />
      </span>
    </label>
  );
}

function WidthInput({
  label,
  percent,
  unit,
  pageWidthIn,
  onPercent,
}: {
  label: string;
  percent: number;
  unit: string;
  pageWidthIn: number;
  onPercent: (percent: number) => void;
}) {
  const { factor, step, decimals } = UNITS[unit];
  const total = factor === 0 ? 100 : pageWidthIn * factor;
  const [draft, setDraft] = useState<string | null>(null);
  const shown = draft ?? ((percent / 100) * total).toFixed(decimals);

  function commit(raw: string) {
    setDraft(raw);
    const value = Number(raw);
    if (raw.trim() !== "" && !Number.isNaN(value)) onPercent((value / total) * 100);
  }

  return (
    <label className="block text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">
      {label}
      <span className="mt-1 flex h-8 items-center rounded-sm border border-gray-200 px-2 focus-within:border-blue-500">
        <input
          type="number"
          step={step}
          value={shown}
          onChange={(event) => commit(event.target.value)}
          onBlur={() => setDraft(null)}
          className="w-full border-0 bg-transparent p-0 text-xs tabular-nums text-slate-800 focus:outline-none"
        />
        <span className="pl-1 text-[10px] text-slate-400">{unit}</span>
      </span>
    </label>
  );
}

function Toggle({ label, value, onChange }: { label: string; value: boolean; onChange: (value: boolean) => void }) {
  return (
    <button
      type="button"
      onClick={() => onChange(!value)}
      aria-pressed={value}
      className="flex items-center justify-between text-xs text-slate-600 hover:text-slate-900"
    >
      {label}
      <span className={cn("relative h-4 w-8 shrink-0 rounded-full transition", value ? "bg-[#136AFB]" : "bg-slate-200")}>
        <span
          className={cn(
            "absolute top-0.5 h-3 w-3 rounded-full bg-white transition-all",
            value ? "left-[18px]" : "left-0.5",
          )}
        />
      </span>
    </button>
  );
}

function SectionBlock({
  section,
  height,
  heightUnit,
  editing,
  dimmed,
  onHeight,
  onEditing,
  signatureLine,
  active,
  onSelect,
  onUp,
  onDown,
  onSwap,
  children,
}: {
  section: Item;
  height: number | null;
  heightUnit: LengthUnit;
  editing: Editing["part"] | null;
  dimmed: boolean;
  onHeight?: (height: number | null) => void;
  onEditing: (part: Editing["part"] | null) => void;
  signatureLine: boolean;
  active: boolean;
  onSelect: () => void;
  onUp: () => void;
  onDown: () => void;
  onSwap?: () => void;
  children?: ReactNode;
}) {
  const { style } = section;
  const fontSize = style.size * 1.6;
  const medicineSample = medicineOptions(section.medicine);
  const isSignature = section.key === "signature";
  const control = "rounded bg-white p-1 text-slate-500 ring-1 ring-slate-200 hover:text-[#136AFB]";
  const insideSpace = { padding: SECTION_SIDES.map((side) => `${spaceOf(style, "section", "padding", side) ?? 0}in`).join(" ") };
  const box = useRef<HTMLDivElement>(null);
  const drag = useRef<{ y: number; height: number } | null>(null);

  const startDrag = (event: ReactPointerEvent<HTMLElement>) => {
    if (!box.current) return;
    event.currentTarget.setPointerCapture(event.pointerId);
    drag.current = { y: event.clientY, height: box.current.offsetHeight };
    onEditing("height");
  };
  const dragTo = (event: ReactPointerEvent<HTMLElement>) => {
    if (!drag.current) return;
    const mm = Math.round((drag.current.height + event.clientY - drag.current.y) / PX_PER_MM);
    onHeight?.(Math.min(MAX_SECTION_MM, Math.max(MIN_SECTION_MM, mm)));
  };
  const endDrag = () => {
    drag.current = null;
    onEditing(null);
  };

  return (
    <div
      className={cn("relative transition-opacity", isSignature && "mt-auto", dimmed && "opacity-40", editing === "section" && "bg-amber-300/50")}
      style={{ padding: SECTION_SIDES.map((side) => `${sectionMargin(style, side)}in`).join(" ") }}
    >
      <div className="relative">
        {editing === "height" && height ? (
          <span
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-0 top-0 z-[1] rounded-md border border-dashed border-[#136AFB] bg-[#136AFB]/10"
            style={{ height: `${height}mm` }}
          />
        ) : null}
        <div
          ref={box}
          onClick={onSelect}
          style={height ? { minHeight: `${height}mm` } : undefined}
          className={cn(
            "group cursor-pointer rounded-md border-l-2 py-1 pl-3 pr-2 transition",
            editing === "section" ? "border-[#136AFB] bg-white" : active || editing ? "border-[#136AFB] bg-blue-50/40" : "border-transparent hover:border-slate-200 hover:bg-slate-50/60",
          )}
        >
          <div style={{ ...insideSpace, ...(editing === "section" ? { background: "linear-gradient(#fff, #fff) content-box, #a7f3d0" } : {}) }}>
            <div className="flex items-start justify-between gap-2">
              <PartBox style={style} part="title" active={editing === "title"} className="min-w-0">
                {section.key === "medicines" ? (
                  <span className="font-serif text-3xl font-bold leading-none" style={{ color: style.color }}>
                    ℞
                  </span>
                ) : !isSignature ? (
                  <span
                    className={cn(style.bold ? "font-bold" : "font-normal", style.italic && "italic", style.underline && "underline")}
                    style={{ fontSize, color: style.color }}
                  >
                    {itemName(section)}
                  </span>
                ) : null}
              </PartBox>
              {!section.print && !isSignature ? (
                <span className="mt-0.5 shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                  Not printed
                </span>
              ) : null}
              <span
                className="ml-auto flex shrink-0 items-center gap-1 opacity-0 transition group-hover:opacity-100"
                onClick={(event) => event.stopPropagation()}
              >
                {!isSignature ? (
                  <button type="button" onClick={onUp} className={control} title="Move up" aria-label="Move up">
                    <ArrowUp className="h-[13px] w-[13px]" />
                  </button>
                ) : null}
                {!isSignature ? (
                  <button type="button" onClick={onDown} className={control} title="Move down" aria-label="Move down">
                    <ArrowDown className="h-[13px] w-[13px]" />
                  </button>
                ) : null}
                {onSwap ? (
                  <button type="button" onClick={onSwap} className={control} title="Move to the other column" aria-label="Move to the other column">
                    <ArrowLeftRight className="h-[13px] w-[13px]" />
                  </button>
                ) : null}
              </span>
            </div>

            <PartBox style={style} part="content" active={editing === "content"}>
              {section.key === "medicines" ? (
                <div className="mt-2 grid gap-y-3" style={{ gridTemplateColumns: `auto ${RX_STEP_TRACKS} 1fr` }}>
                  {[
                    ["Tab.", "Napa Extra 500 mg", "Paracetamol", "0+0+1", "After meal", "7 days"],
                    ["Cap.", "Seclo 20 mg", "Omeprazole", "1+0+1", "Before meal", "14 days"],
                  ].map(([form, brand, generic, frequency, instruction, duration], index) => (
                    <div key={brand} className="col-span-full grid grid-cols-subgrid">
                      {medicineSample.bullet === "none" ? (
                        <span />
                      ) : (
                        <span className="pr-3 text-sm font-bold">{medicineMarker(medicineSample.bullet, index)}</span>
                      )}
                      <div className="col-span-4 grid grid-cols-subgrid">
                        <p className="col-span-full font-semibold">
                          {medicineSample.showForm ? `${form} ` : ""}
                          {brand}
                          {medicineSample.showGeneric ? (
                            <span className="ml-1.5" style={genericStyle(medicineSample, MUTED, "pt", 1.2)}>
                              ({generic})
                            </span>
                          ) : null}
                        </p>
                        <RxStepLine step={{ frequency, instruction, duration }} className="text-sm text-slate-600" />
                      </div>
                    </div>
                  ))}
                </div>
              ) : isSignature ? (
                <div
                  className={cn(
                    "ml-auto mt-10 w-48 pt-1 text-center text-sm",
                    signatureLine && "border-t border-slate-600",
                  )}
                >
                  Doctor&apos;s signature
                </div>
              ) : (
                <ul className={cn("mt-1 space-y-0.5 pl-5 text-[15px] marker:text-slate-300", bulletClass[style.bullet])}>
                  {section.custom
                    ? customSampleLines(section.custom).map((line) => <li key={line}>{line}</li>)
                    : (sample[section.key] ?? <li className="text-slate-400">Your text will appear here</li>)}
                </ul>
              )}
            </PartBox>
          </div>
        </div>
        {onHeight ? (
          <span
            data-rx-keep-open
            onPointerDown={startDrag}
            onPointerMove={dragTo}
            onPointerUp={endDrag}
            onPointerCancel={endDrag}
            title="Drag to change the height"
            className="group/height flex h-5 cursor-row-resize touch-none items-center gap-2"
          >
            <span
              className={cn(
                "h-0.5 flex-1 rounded-full transition group-hover/height:bg-[#136AFB]",
                editing === "height" ? "bg-[#136AFB]" : "bg-slate-200",
              )}
            />
            <span className={cn("text-[11px] tabular-nums", editing === "height" ? "font-semibold text-[#136AFB]" : "text-slate-400")}>
              {height ? `${toUnit(height / 25.4, heightUnit)} ${heightUnit}` : "Auto"}
            </span>
          </span>
        ) : null}
      </div>
      {children}
    </div>
  );
}

function Inspector({
  section,
  offset,
  error,
  focusName,
  ownPad,
  unit,
  onUnit,
  onHeight,
  onEditing,
  onTitle,
  onRemove,
  onStyle,
  onResetStyle,
  onClose,
}: {
  section: Item;
  offset: PanelOffset;
  ownPad: boolean;
  unit: LengthUnit;
  onUnit: (unit: LengthUnit) => void;
  onHeight: (height: number | null) => void;
  onEditing: (part: Editing["part"] | null) => void;
  error?: string;
  focusName: boolean;
  onTitle: (patch: Partial<Item>) => void;
  onRemove?: () => void;
  onStyle: (patch: Partial<RxSectionStyle>) => void;
  onResetStyle: () => void;
  onClose: () => void;
}) {
  const { ref, style: position, reposition } = useAnchoredPanel(offset);
  const [tab, setTab] = useState<RxSectionPart>(focusName || error ? "title" : "section");
  useOutside(ref, onClose);
  const nameInput = useRef<HTMLInputElement>(null);
  const { style } = section;
  const custom = isCustomKey(section.key);
  const fixed = ownPad && section.height !== null;

  useEffect(() => {
    if (!focusName) return;
    nameInput.current?.focus();
    nameInput.current?.select();
  }, [focusName]);

  useEffect(() => reposition(), [tab, section, reposition]);

  const medicine = section.key === "medicines" ? (section.medicine ?? medicineOptions()) : null;
  const setMedicine = (patch: Partial<RxMedicineOptions>) =>
    medicine && onTitle({ medicine: { ...medicine, ...patch } });
  const setGeneric = (patch: Partial<RxMedicineOptions["generic"]>) =>
    medicine && setMedicine({ generic: { ...medicine.generic, ...patch } });

  const setOption = (key: keyof RxCustomOptions, value: boolean) => {
    if (!section.custom) return;
    if (key === "textarea") {
      onTitle({ custom: { search: !value, duration: false, note: false, textarea: value } });
      return;
    }

    onTitle({ custom: { ...section.custom, [key]: value } });
  };

  const toggle = (key: "bold" | "italic" | "underline", Icon: typeof Bold) => (
    <button
      type="button"
      onClick={() => onStyle({ [key]: !style[key] })}
      aria-label={key}
      aria-pressed={style[key]}
      className={cn(
        "flex h-8 w-8 items-center justify-center rounded border transition",
        style[key]
          ? "border-[#136AFB] bg-blue-50 text-[#136AFB]"
          : "border-slate-200 text-slate-600 hover:bg-slate-50",
      )}
    >
      <Icon className="h-3.5 w-3.5" />
    </button>
  );

  const field =
    "mt-1 h-9 w-full rounded-sm border border-gray-200 px-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-blue-500";

  return (
    <div
      ref={ref}
      style={position}
      className="z-40 flex max-h-[calc(100vh-5rem)] w-[320px] max-w-[calc(100vw-1.5rem)] flex-col rounded-2xl bg-white shadow-[0_12px_32px_rgba(15,23,42,0.14)] ring-1 ring-slate-200"
    >
      <div className="flex items-center justify-between border-b border-slate-100 px-4 py-2.5">
        <span className="truncate text-sm font-semibold text-slate-800">{itemName(section)}</span>
        <button
          type="button"
          onClick={onClose}
          title="Close"
          aria-label="Close"
          className="-mr-1 rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
        >
          <X className="h-[15px] w-[15px]" />
        </button>
      </div>

      <div className="flex items-center gap-2 border-b border-slate-100 px-4 py-2">
        <div role="tablist" aria-label="What to change" className="grid flex-1 grid-cols-3 gap-1 rounded-md bg-slate-100 p-1">
          {PARTS.map((item) => (
            <button
              key={item.key}
              type="button"
              role="tab"
              aria-selected={tab === item.key}
              onClick={() => setTab(item.key)}
              className={cn(
                "h-7 rounded text-xs font-medium transition",
                tab === item.key ? "bg-white text-[#136AFB] shadow-sm" : "text-slate-600 hover:text-slate-900",
              )}
            >
              {item.label}
            </button>
          ))}
        </div>
        <div className="w-[4.5rem]">
          <Select
            bare
            value={unit}
            onChange={(event) => onUnit(event.target.value as LengthUnit)}
            aria-label="Size unit"
            className="h-8 w-full rounded-sm border border-gray-200 px-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none"
          >
            {LENGTH_UNITS.map((item) => (
              <option key={item.key} value={item.key}>
                {item.label}
              </option>
            ))}
          </Select>
        </div>
      </div>

      <div className="thin-scrollbar min-h-0 flex-1 space-y-4 overflow-y-auto p-4">
        {tab === "section" ? (
          <>
            <div onFocus={() => onEditing("height")} onBlur={() => onEditing(null)}>
              <p className="text-sm text-slate-700">Height</p>
              <div className="mt-1 flex items-center gap-2">
                <div className="grid flex-1 grid-cols-2 gap-1 rounded-md bg-slate-100 p-1">
                  {[
                    { label: "Auto", fixed: false },
                    { label: "Fixed", fixed: true },
                  ].map((option) => (
                    <button
                      key={option.label}
                      type="button"
                      disabled={!ownPad}
                      aria-pressed={fixed === option.fixed}
                      onClick={() => onHeight(option.fixed ? (section.height ?? DEFAULT_HEIGHT_MM) : null)}
                      className={cn(
                        "h-7 rounded text-xs font-medium transition disabled:opacity-50",
                        fixed === option.fixed ? "bg-white text-[#136AFB] shadow-sm" : "text-slate-600 hover:text-slate-900",
                      )}
                    >
                      {option.label}
                    </button>
                  ))}
                </div>
                <LengthField
                  value={fixed && section.height ? section.height / 25.4 : null}
                  onChange={(inches) => onHeight(inches ? Math.round(inches * 254) / 10 : null)}
                  unit={unit}
                  max={MAX_SECTION_MM / 25.4}
                  placeholder="Auto"
                  ariaLabel={`${itemName(section)} height`}
                  allowEmpty
                  className={cn("w-20 shrink-0", smallField, !ownPad && "pointer-events-none opacity-50")}
                />
              </div>
              {ownPad ? null : <p className="mt-1 text-xs text-slate-500">Choose Own pad under Printing on to set a height.</p>}
            </div>

            <div className="flex items-center justify-between gap-3">
              <label htmlFor={`print-${section.key}`} className="text-sm text-slate-700">
                Print this section
              </label>
              <Switch
                id={`print-${section.key}`}
                checked={section.print}
                onChange={(value) => onTitle({ print: value })}
                label="Print this section"
              />
            </div>
          </>
        ) : null}

        {tab === "title" ? (
          <>
            {custom ? (
              <div>
                <label className="block text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">
                  Name
                  <input
                    ref={nameInput}
                    value={section.title}
                    maxLength={RX_CUSTOM_TITLE_MAX}
                    aria-invalid={!!error}
                    onChange={(event) => onTitle({ title: event.target.value })}
                    className={cn(field, error && "border-red-400 focus:border-red-500 focus:ring-red-500")}
                  />
                </label>
                {error ? (
                  <p role="alert" className="mt-1 text-xs text-red-600">
                    {error}
                  </p>
                ) : null}
              </div>
            ) : section.key !== "medicines" ? (
              <label className="block text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">
                Title
                <input value={section.title} onChange={(event) => onTitle({ title: event.target.value })} className={field} />
              </label>
            ) : null}

            <div className="flex items-center gap-2">
              <div className="flex h-8 items-center rounded border border-slate-200">
                <button
                  type="button"
                  aria-label="Smaller"
                  onClick={() => onStyle({ size: Math.max(8, Math.round((style.size - 0.5) * 2) / 2) })}
                  className="px-2 text-slate-600 hover:text-slate-900"
                >
                  <Minus className="h-[13px] w-[13px]" />
                </button>
                <span className="w-12 text-center text-xs tabular-nums text-slate-700">{style.size}pt</span>
                <button
                  type="button"
                  aria-label="Larger"
                  onClick={() => onStyle({ size: Math.min(28, Math.round((style.size + 0.5) * 2) / 2) })}
                  className="px-2 text-slate-600 hover:text-slate-900"
                >
                  <Plus className="h-[13px] w-[13px]" />
                </button>
              </div>
              {toggle("bold", Bold)}
              {toggle("italic", Italic)}
              {toggle("underline", Underline)}
              <label
                className="flex h-8 w-8 cursor-pointer items-center justify-center rounded border border-slate-200 hover:bg-slate-50"
                title="Title colour"
              >
                <span className="h-4 w-4 rounded-sm ring-1 ring-slate-200" style={{ background: style.color }} />
                <input
                  type="color"
                  value={style.color}
                  onChange={(event) => onStyle({ color: event.target.value })}
                  className="sr-only"
                />
              </label>
            </div>
          </>
        ) : null}

        {tab === "content" ? (
          <>
            {custom && section.custom ? (
              <div className="space-y-2">
                <p className="text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">Writer inputs</p>
                {(
                  [
                    ["textarea", "Text area"],
                    ["search", "Input with search"],
                    ["duration", "Duration"],
                    ["note", "Note"],
                  ] as const
                ).map(([key, label]) => {
                  const locked = key !== "textarea" && !!section.custom?.textarea;

                  return (
                    <div
                      key={key}
                      className={cn("flex items-center gap-2.5 text-sm text-slate-700", locked && "pointer-events-none opacity-40")}
                      title={locked ? "Not available with a text area" : undefined}
                    >
                      <Checkbox checked={section.custom?.[key] ?? false} onChange={(value) => setOption(key, value)} />
                      <button
                        type="button"
                        tabIndex={locked ? -1 : undefined}
                        onClick={() => setOption(key, !section.custom?.[key])}
                        className="text-left"
                      >
                        {label}
                      </button>
                    </div>
                  );
                })}
              </div>
            ) : null}

            {medicine ? (
              <div className="space-y-3 rounded-md bg-slate-50 p-3">
                <p className="text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">Medicine details</p>
                <div className="flex items-center justify-between gap-3">
                  <label htmlFor="rx-show-form" className="text-sm text-slate-700">
                    Show dosage form
                  </label>
                  <Switch
                    id="rx-show-form"
                    checked={medicine.showForm}
                    onChange={(value) => setMedicine({ showForm: value })}
                    label="Show dosage form"
                  />
                </div>
                <div className="flex items-center justify-between gap-3">
                  <label htmlFor="rx-show-generic" className="text-sm text-slate-700">
                    Show generic name
                  </label>
                  <Switch
                    id="rx-show-generic"
                    checked={medicine.showGeneric}
                    onChange={(value) => setMedicine({ showGeneric: value })}
                    label="Show generic name"
                  />
                </div>
                {medicine.showGeneric ? (
                  <div className="space-y-2 border-t border-slate-200 pt-3">
                    <p className="text-xs text-slate-500">Generic name style</p>
                    <div className="flex items-center gap-2">
                      <div className="flex h-8 items-center rounded border border-slate-200 bg-white">
                        <button
                          type="button"
                          aria-label="Smaller generic name"
                          onClick={() => setGeneric({ size: Math.max(6, (medicine.generic.size ?? style.size) - 0.5) })}
                          className="px-2 text-slate-600 hover:text-slate-900"
                        >
                          <Minus className="h-[13px] w-[13px]" />
                        </button>
                        <span className="w-12 text-center text-xs tabular-nums text-slate-700">
                          {medicine.generic.size ? `${medicine.generic.size}pt` : "Auto"}
                        </span>
                        <button
                          type="button"
                          aria-label="Larger generic name"
                          onClick={() => setGeneric({ size: Math.min(24, (medicine.generic.size ?? style.size) + 0.5) })}
                          className="px-2 text-slate-600 hover:text-slate-900"
                        >
                          <Plus className="h-[13px] w-[13px]" />
                        </button>
                      </div>
                      {(
                        [
                          ["bold", Bold],
                          ["italic", Italic],
                          ["underline", Underline],
                        ] as const
                      ).map(([key, Icon]) => (
                        <button
                          key={key}
                          type="button"
                          aria-label={`Generic ${key}`}
                          aria-pressed={medicine.generic[key]}
                          onClick={() => setGeneric({ [key]: !medicine.generic[key] })}
                          className={cn(
                            "flex h-8 w-8 items-center justify-center rounded border transition",
                            medicine.generic[key]
                              ? "border-[#136AFB] bg-blue-50 text-[#136AFB]"
                              : "border-slate-200 bg-white text-slate-600 hover:bg-slate-50",
                          )}
                        >
                          <Icon className="h-3.5 w-3.5" />
                        </button>
                      ))}
                      <label
                        className="flex h-8 w-8 cursor-pointer items-center justify-center rounded border border-slate-200 bg-white hover:bg-slate-50"
                        title="Generic name colour"
                      >
                        <span className="h-4 w-4 rounded-sm ring-1 ring-slate-200" style={{ background: medicine.generic.color ?? MUTED }} />
                        <input
                          type="color"
                          value={medicine.generic.color ?? MUTED}
                          onChange={(event) => setGeneric({ color: event.target.value })}
                          className="sr-only"
                        />
                      </label>
                    </div>
                    <button
                      type="button"
                      onClick={() => setMedicine({ generic: DEFAULT_MEDICINE_OPTIONS.generic })}
                      className="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-900"
                    >
                      <RotateCcw className="h-[13px] w-[13px]" /> Use default style
                    </button>
                  </div>
                ) : null}
              </div>
            ) : null}

              <label className="block text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">
                Bullet
                <Select bare
                  value={medicine ? medicine.bullet : style.bullet}
                  onChange={(event) =>
                    medicine
                      ? setMedicine({ bullet: event.target.value as RxBullet })
                      : onStyle({ bullet: event.target.value as RxBullet })
                  }
                  className="mt-1 h-8 w-full rounded-sm border border-gray-200 px-2 text-xs text-slate-700 focus:border-blue-500 focus:outline-none"
                >
                  <option value="dot">Dot</option>
                  <option value="number">Number</option>
                  <option value="none">None</option>
                </Select>
              </label>
          </>
        ) : null}

        <SpacingFields style={style} part={tab} unit={unit} onChange={onStyle} onEditing={onEditing} />

        <button
          type="button"
          onClick={onResetStyle}
          className="inline-flex items-center gap-1.5 text-xs text-slate-500 hover:text-slate-900"
        >
          <RotateCcw className="h-[13px] w-[13px]" /> Reset this section
        </button>

        {onRemove ? (
          <button
            type="button"
            onClick={onRemove}
            className="flex w-full items-center justify-center gap-1.5 rounded-md border border-red-200 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
          >
            <Trash2 className="h-[13px] w-[13px]" /> Remove section
          </button>
        ) : null}
      </div>
    </div>
  );
}
