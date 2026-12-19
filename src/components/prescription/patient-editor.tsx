"use client";

import { useEffect, useLayoutEffect, useRef, useState, type CSSProperties } from "react";
import { GripVertical, Minus, Plus, Settings, X } from "lucide-react";
import { Select } from "@/components/ui/select";
import {
  DEFAULT_PATIENT_GAP,
  DEFAULT_PATIENT_SPACE_BOTTOM,
  DEFAULT_PATIENT_SPACE_TOP,
  MAX_PATIENT_SIZE,
  MAX_PATIENT_SPACE,
  MIN_PATIENT_SIZE,
  patientCellStyle,
  patientDefinition,
  patientFieldsOf,
  patientGapOf,
  patientLabelOf,
  patientSizeOf,
  patientSpacingOf,
  reorderFields,
  testValue,
  unusedFields,
} from "@/lib/prescription/patient";
import { SIZE_UNITS, stepOf, toUnit, type SizeUnit } from "@/lib/prescription/units";
import { cn } from "@/lib/utils";
import type { RxPatientField, RxPatientSides, RxPrintLayout } from "@/types/prescription";
import { LengthField } from "./length-field";
import { paperDims } from "./sheet";

const inputClass =
  "h-10 w-full rounded-md border-0 px-3 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]";

const SIDES = ["top", "right", "bottom", "left"] as const;

const contentInches = (print: RxPrintLayout) => {
  const paper = paperDims(print);

  return Math.max(1, (paper.width - print.margins.left - print.margins.right) / 25.4);
};

interface PatientEditorProps {
  print: RxPrintLayout;
  onChange: (patch: Partial<RxPrintLayout>) => void;
}

export function PatientEditor({ print, onChange }: PatientEditorProps) {
  const fields = patientFieldsOf(print);
  const base = contentInches(print);
  const [unit, setUnit] = useState<SizeUnit>("in");
  const [selected, setSelected] = useState<RxPatientField | null>(null);
  const [open, setOpen] = useState<RxPatientField | null>(null);
  const [menu, setMenu] = useState(false);
  const [drag, setDrag] = useState<number | null>(null);
  const [over, setOver] = useState<number | null>(null);

  const commit = (next: RxPatientField[]) => onChange({ patientFields: next });

  const setLabel = (key: RxPatientField, value: string) =>
    onChange({ patientLabels: { ...print.patientLabels, [key]: value } });

  const finishLabel = (key: RxPatientField) => {
    if (print.patientLabels[key]?.trim()) return;
    const labels = { ...print.patientLabels };
    delete labels[key];
    onChange({ patientLabels: labels });
  };

  const setSize = (key: RxPatientField, inches: number | null) => {
    const sizes = { ...print.patientSizes };
    if (inches === null) delete sizes[key];
    else sizes[key] = Math.round(inches * 1000) / 1000;
    onChange({ patientSizes: sizes });
  };

  const drop = (index: number) => {
    if (drag === null) return;
    commit(reorderFields(fields, drag, index));
    setDrag(null);
    setOver(null);
  };

  return (
    <div className="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
      <div className="xl:sticky xl:top-20 xl:h-[calc(100vh-7rem)] xl:self-start">
        <PatientPagePreview
          print={print}
          unit={unit}
          selected={selected}
          onSelect={setSelected}
          onSize={setSize}
        />
      </div>

      <div className="space-y-5">
        <div className="flex items-center justify-between gap-4">
          <p className="text-sm text-slate-600">All lengths below use</p>
          <div className="w-28">
            <Select bare value={unit} onChange={(event) => setUnit(event.target.value as SizeUnit)} className={inputClass} aria-label="Unit">
              {SIZE_UNITS.map((item) => (
                <option key={item.key} value={item.key}>
                  {item.label}
                </option>
              ))}
            </Select>
          </div>
        </div>

        <div className="space-y-2">
          {fields.map((key, index) => (
            <div
              key={key}
              onDragOver={(event) => {
                if (drag === null) return;
                event.preventDefault();
                setOver(index);
              }}
              onDrop={(event) => {
                event.preventDefault();
                drop(index);
              }}
              className={cn(
                "relative flex items-center gap-2 rounded-lg bg-white px-2 py-1.5 ring-1 transition",
                selected === key ? "ring-2 ring-[#136AFB]" : "ring-slate-200",
                over === index && drag !== null && drag !== index && "border-t-2 border-[#136AFB]",
                drag === index && "opacity-40",
              )}
            >
              <span
                draggable
                onDragStart={(event) => {
                  const item = (event.currentTarget as HTMLElement).parentElement;
                  if (item) event.dataTransfer.setDragImage(item, 16, 16);
                  event.dataTransfer.effectAllowed = "move";
                  setDrag(index);
                }}
                onDragEnd={() => {
                  setDrag(null);
                  setOver(null);
                }}
                title="Drag to move"
                aria-label="Drag to move"
                className="cursor-grab touch-none rounded p-1 text-slate-400 hover:bg-slate-100 active:cursor-grabbing"
              >
                <GripVertical className="h-4 w-4" />
              </span>

              <input
                value={print.patientLabels[key] ?? patientDefinition(key).label}
                onChange={(event) => setLabel(key, event.target.value)}
                onFocus={() => setSelected(key)}
                onBlur={() => finishLabel(key)}
                maxLength={30}
                aria-label={`Label for ${patientDefinition(key).label}`}
                className={cn(inputClass, "min-w-0 flex-1")}
              />

              <LengthField
                base={base}
                value={patientSizeOf(print, key)}
                onChange={(inches) => setSize(key, inches)}
                unit={unit}
                min={MIN_PATIENT_SIZE}
                max={MAX_PATIENT_SIZE}
                allowEmpty
                placeholder="Auto"
                ariaLabel={`Width of ${patientLabelOf(print, key)}`}
                className="w-32 shrink-0"
              />

              <button
                type="button"
                onClick={() => {
                  setSelected(key);
                  setOpen(open === key ? null : key);
                }}
                aria-label={`Settings for ${patientLabelOf(print, key)}`}
                aria-expanded={open === key}
                className={cn("rounded-md p-2 hover:bg-slate-100", open === key ? "bg-slate-100 text-[#136AFB]" : "text-slate-500")}
              >
                <Settings className="h-[18px] w-[18px]" strokeWidth={1.7} />
              </button>

              <button
                type="button"
                disabled={fields.length <= 1}
                onClick={() => {
                  commit(fields.filter((item) => item !== key));
                  if (selected === key) setSelected(null);
                  if (open === key) setOpen(null);
                }}
                aria-label={`Remove ${patientLabelOf(print, key)}`}
                className="rounded-md p-2 text-slate-400 hover:bg-slate-100 hover:text-red-600 disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-slate-400"
              >
                <X className="h-[18px] w-[18px]" />
              </button>

              {open === key ? (
                <FieldSettings print={print} field={key} unit={unit} base={base} onChange={onChange} onClose={() => setOpen(null)} />
              ) : null}
            </div>
          ))}
        </div>

        <AddField
          open={menu}
          unused={unusedFields(fields)}
          onToggle={() => setMenu(!menu)}
          onClose={() => setMenu(false)}
          onPick={(key) => {
            commit([...fields, key]);
            setSelected(key);
            setMenu(false);
          }}
        />

        <div className="grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-3">
          <label className="block text-sm font-medium text-slate-700">
            Gap between fields
            <LengthField
              base={base}
              value={patientGapOf(print)}
              onChange={(inches) => onChange({ patientGap: inches ?? DEFAULT_PATIENT_GAP })}
              unit={unit}
              max={2}
              ariaLabel="Gap between fields"
              className="mt-1.5"
            />
          </label>
          <label className="block text-sm font-medium text-slate-700">
            Space above
            <LengthField
              base={base}
              value={print.patientSpaceTop ?? DEFAULT_PATIENT_SPACE_TOP}
              onChange={(inches) => onChange({ patientSpaceTop: inches ?? DEFAULT_PATIENT_SPACE_TOP })}
              unit={unit}
              max={2}
              ariaLabel="Space above the patient section"
              className="mt-1.5"
            />
          </label>
          <label className="block text-sm font-medium text-slate-700">
            Space below
            <LengthField
              base={base}
              value={print.patientSpaceBottom ?? DEFAULT_PATIENT_SPACE_BOTTOM}
              onChange={(inches) => onChange({ patientSpaceBottom: inches ?? DEFAULT_PATIENT_SPACE_BOTTOM })}
              unit={unit}
              max={2}
              ariaLabel="Space below the patient section"
              className="mt-1.5"
            />
          </label>
        </div>
      </div>
    </div>
  );
}

function AddField({
  open,
  unused,
  onToggle,
  onClose,
  onPick,
}: {
  open: boolean;
  unused: readonly RxPatientField[];
  onToggle: () => void;
  onClose: () => void;
  onPick: (key: RxPatientField) => void;
}) {
  const root = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const close = (event: MouseEvent) => {
      if (!root.current?.contains(event.target as Node)) onClose();
    };
    window.addEventListener("mousedown", close);

    return () => window.removeEventListener("mousedown", close);
  }, [open, onClose]);

  return (
    <div ref={root} className="relative">
      <button
        type="button"
        disabled={unused.length === 0}
        onClick={onToggle}
        aria-expanded={open}
        className="inline-flex items-center gap-1.5 text-sm font-medium text-[#136AFB] hover:underline disabled:text-slate-400 disabled:no-underline"
      >
        <Plus className="h-4 w-4" /> Add field
      </button>
      {open ? (
        <div className="absolute left-0 top-full z-30 mt-1 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
          {unused.map((key) => (
            <button
              key={key}
              type="button"
              onClick={() => onPick(key)}
              className="block w-full rounded-lg px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-100"
            >
              {patientDefinition(key).label}
            </button>
          ))}
        </div>
      ) : null}
    </div>
  );
}

function FieldSettings({
  print,
  field: key,
  unit,
  base,
  onChange,
  onClose,
}: {
  print: RxPrintLayout;
  field: RxPatientField;
  unit: SizeUnit;
  base: number;
  onChange: (patch: Partial<RxPrintLayout>) => void;
  onClose: () => void;
}) {
  const root = useRef<HTMLDivElement>(null);
  const spacing = patientSpacingOf(print, key);
  const definition = patientDefinition(key);

  useEffect(() => {
    const close = (event: MouseEvent) => {
      const target = event.target as Node;
      if (root.current?.parentElement?.contains(target)) return;
      onClose();
    };
    const escape = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("mousedown", close);
    window.addEventListener("keydown", escape);

    return () => {
      window.removeEventListener("mousedown", close);
      window.removeEventListener("keydown", escape);
    };
  }, [onClose]);

  const setSpacing = (group: "margin" | "padding", side: (typeof SIDES)[number], inches: number | null) =>
    onChange({
      patientSpacing: {
        ...print.patientSpacing,
        [key]: { ...spacing, [group]: { ...spacing[group], [side]: inches ?? 0 } },
      },
    });

  const setSample = (value: string) => onChange({ patientSamples: { ...print.patientSamples, [key]: value } });

  const sidesInputs = (group: "margin" | "padding", label: string) => (
    <div>
      <p className="mb-1.5 text-sm font-medium text-slate-700">{label}</p>
      <div className="grid grid-cols-2 gap-2">
        {SIDES.map((side) => (
          <label key={side} className="block text-xs capitalize text-slate-500">
            {side}
            <LengthField
              base={base}
              value={spacing[group][side]}
              onChange={(inches) => setSpacing(group, side, inches)}
              unit={unit}
              max={MAX_PATIENT_SPACE}
              ariaLabel={`${label} ${side}`}
              className="mt-1"
            />
          </label>
        ))}
      </div>
    </div>
  );

  return (
    <div
      ref={root}
      role="dialog"
      aria-label={`${definition.label} settings`}
      className="absolute right-0 top-full z-30 mt-2 w-[24rem] max-w-[calc(100vw-2rem)] space-y-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xl"
    >
      {key === "gender" ? (
        <>
          <div>
            <p className="mb-1.5 text-sm font-medium text-slate-700">Shows as</p>
            <div className="grid grid-cols-2 gap-2">
              {(
                [
                  ["full", "Female / Male"],
                  ["short", "F / M"],
                ] as const
              ).map(([value, label]) => (
                <button
                  key={value}
                  type="button"
                  aria-pressed={(print.genderFormat ?? "full") === value}
                  onClick={() => onChange({ genderFormat: value })}
                  className={cn(
                    "h-10 rounded-md text-sm ring-1 transition",
                    (print.genderFormat ?? "full") === value
                      ? "font-semibold text-[#136AFB] ring-2 ring-[#136AFB]"
                      : "text-slate-700 ring-slate-200 hover:ring-slate-400",
                  )}
                >
                  {label}
                </button>
              ))}
            </div>
          </div>
          <label className="block text-sm font-medium text-slate-700">
            Test value
            <div className="mt-1.5">
              <Select
                bare
                value={print.patientSamples?.gender?.trim() || definition.sample}
                onChange={(event) => setSample(event.target.value)}
                className={inputClass}
              >
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </Select>
            </div>
          </label>
        </>
      ) : (
        <label className="block text-sm font-medium text-slate-700">
          Test value
          <input
            value={print.patientSamples?.[key] ?? ""}
            onChange={(event) => setSample(event.target.value)}
            maxLength={60}
            placeholder={definition.sample}
            className={cn(inputClass, "mt-1.5")}
          />
          {key === "age" ? <span className="mt-1 block text-xs font-normal text-slate-500">Always shown in years</span> : null}
        </label>
      )}

      {sidesInputs("margin", "Margin")}
      {sidesInputs("padding", "Padding")}

      <button
        type="button"
        onClick={() => {
          const rest = { ...print.patientSpacing };
          delete rest[key];
          onChange({ patientSpacing: rest });
        }}
        className="text-sm text-slate-500 hover:text-slate-900"
      >
        Reset margin and padding
      </button>
    </div>
  );
}

const hasSides = (sides: RxPatientSides) => SIDES.some((side) => (sides[side] ?? 0) > 0);

function PatientPagePreview({
  print,
  unit,
  selected,
  onSelect,
  onSize,
}: {
  print: RxPrintLayout;
  unit: SizeUnit;
  selected: RxPatientField | null;
  onSelect: (field: RxPatientField | null) => void;
  onSize: (field: RxPatientField, inches: number | null) => void;
}) {
  const box = useRef<HTMLDivElement>(null);
  const cells = useRef(new Map<RxPatientField, HTMLDivElement>());
  const [room, setRoom] = useState({ width: 0, height: 0 });
  const paper = paperDims(print);
  const fields = patientFieldsOf(print);
  const gap = patientGapOf(print);
  const base = contentInches(print);

  useLayoutEffect(() => {
    const element = box.current;
    if (!element) return;
    const measure = () => setRoom({ width: element.clientWidth, height: element.clientHeight });
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);

    return () => observer.disconnect();
  }, []);

  const MM = 96 / 25.4;
  const zoom = Math.max(0.2, Math.min((room.width - 24) / (paper.width * MM), (room.height - 16) / (paper.height * MM)));

  const measured = (key: RxPatientField) => {
    const element = cells.current.get(key);

    return element ? element.getBoundingClientRect().width / zoom / 96 : 1;
  };

  const nudge = (key: RxPatientField, direction: 1 | -1) => {
    const current = patientSizeOf(print, key) ?? measured(key);
    onSize(key, Math.min(MAX_PATIENT_SIZE, Math.max(MIN_PATIENT_SIZE, current + direction * stepOf(unit, base))));
  };

  const startResize = (key: RxPatientField, event: React.PointerEvent<HTMLSpanElement>) => {
    event.preventDefault();
    event.stopPropagation();
    const target = event.currentTarget;
    target.setPointerCapture(event.pointerId);
    const startX = event.clientX;
    const startSize = patientSizeOf(print, key) ?? measured(key);

    const move = (pointer: PointerEvent) => {
      const inches = startSize + (pointer.clientX - startX) / zoom / 96;
      onSize(key, Math.min(MAX_PATIENT_SIZE, Math.max(MIN_PATIENT_SIZE, inches)));
    };
    const end = () => {
      target.removeEventListener("pointermove", move);
      target.removeEventListener("pointerup", end);
      target.removeEventListener("pointercancel", end);
    };
    target.addEventListener("pointermove", move);
    target.addEventListener("pointerup", end);
    target.addEventListener("pointercancel", end);
  };

  const badge = (value: number, tone: "margin" | "padding", style: CSSProperties) =>
    value > 0 ? (
      <span
        className={cn(
          "pointer-events-none absolute z-10 rounded font-semibold tabular-nums leading-none text-white",
          tone === "margin" ? "bg-amber-500" : "bg-emerald-600",
        )}
        style={{ fontSize: `${10 / zoom}px`, padding: `${2 / zoom}px ${4 / zoom}px`, ...style }}
      >
        {toUnit(value, unit, base)}
      </span>
    ) : null;

  return (
    <div className="flex h-full min-h-[560px] flex-col rounded-lg bg-slate-100 p-4">
      <div className="mb-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-slate-600">
        <span className="inline-flex items-center gap-2">
          <span className="h-3 w-3 rounded-sm bg-amber-300" /> Margin
        </span>
        <span className="inline-flex items-center gap-2">
          <span className="h-3 w-3 rounded-sm bg-emerald-300" /> Padding
        </span>
        <span className="ml-auto text-xs text-slate-500">Click a field to resize it</span>
      </div>

      <div ref={box} className="relative flex flex-1 items-start justify-center overflow-hidden">
        <div
          className="relative shrink-0 bg-white shadow"
          style={{
            width: `${paper.width}mm`,
            height: `${paper.height}mm`,
            zoom,
            padding: `${print.margins.top}mm ${print.margins.right}mm ${print.margins.bottom}mm ${print.margins.left}mm`,
            fontSize: `${print.fontSize}pt`,
            lineHeight: 1.45,
            color: "#0f172a",
          }}
          onClick={() => onSelect(null)}
        >
          <div
            className="pointer-events-none absolute border border-dashed border-sky-300"
            style={{
              left: `${print.margins.left}mm`,
              right: `${print.margins.right}mm`,
              top: `${print.margins.top}mm`,
              bottom: `${print.margins.bottom}mm`,
            }}
          />

          <div className="flex justify-between gap-6 opacity-60" style={{ height: `${Math.max(14, print.showHeader ? 22 : print.headerSpace)}mm` }}>
            <div className="w-1/3 space-y-2">
              <div className="h-3 bg-slate-300" />
              <div className="h-2 w-2/3 bg-slate-200" />
            </div>
            <div className="w-1/4 space-y-2">
              <div className="h-2 bg-slate-200" />
              <div className="h-2 w-3/4 bg-slate-200" />
            </div>
          </div>

          <div
            style={{
              borderTop: "1px solid #475569",
              borderBottom: "1px solid #475569",
              marginTop: `${print.patientSpaceTop ?? DEFAULT_PATIENT_SPACE_TOP}in`,
            }}
            className="relative px-[0.5em] py-[0.5em]"
          >
            <div className="flex flex-wrap" style={{ columnGap: `${gap}in`, rowGap: `${gap / 2}in` }}>
              {fields.map((key) => {
                const cell = patientCellStyle(print, key);
                const spacing = patientSpacingOf(print, key);
                const active = selected === key;
                const size = patientSizeOf(print, key);

                return (
                  <div
                    key={key}
                    onClick={(event) => {
                      event.stopPropagation();
                      onSelect(key);
                    }}
                    style={{
                      ...cell.slot,
                      outline: active ? `${2 / zoom}px solid #136AFB` : `${1 / zoom}px dashed #cbd5e1`,
                      background: hasSides(spacing.margin) ? "#fcd34d66" : undefined,
                    }}
                    className="relative min-w-0 cursor-pointer"
                  >
                    <div
                      ref={(element) => {
                        if (element) cells.current.set(key, element);
                        else cells.current.delete(key);
                      }}
                      style={{ ...cell.box, background: hasSides(spacing.padding) ? "#6ee7b755" : "#fff" }}
                      className={cell.fixed ? "break-words" : "whitespace-nowrap"}
                    >
                      <span className="font-semibold">{patientLabelOf(print, key)}:</span> {testValue(print, key) || "—"}
                    </div>

                    {badge(spacing.margin.top, "margin", { top: 0, left: "50%", transform: "translateX(-50%)" })}
                    {badge(spacing.margin.bottom, "margin", { bottom: 0, left: "50%", transform: "translateX(-50%)" })}
                    {badge(spacing.margin.left, "margin", { left: 0, top: "50%", transform: "translateY(-50%)" })}
                    {badge(spacing.margin.right, "margin", { right: 0, top: "50%", transform: "translateY(-50%)" })}
                    <span
                      className="pointer-events-none absolute"
                      style={{
                        left: `${spacing.margin.left}in`,
                        right: `${spacing.margin.right}in`,
                        top: `${spacing.margin.top}in`,
                        bottom: `${spacing.margin.bottom}in`,
                      }}
                    >
                      {badge(spacing.padding.top, "padding", { top: 0, left: "50%", transform: "translateX(-50%)" })}
                      {badge(spacing.padding.bottom, "padding", { bottom: 0, left: "50%", transform: "translateX(-50%)" })}
                      {badge(spacing.padding.left, "padding", { left: 0, top: "50%", transform: "translateY(-50%)" })}
                      {badge(spacing.padding.right, "padding", { right: 0, top: "50%", transform: "translateY(-50%)" })}
                    </span>

                    {active ? (
                      <>
                        <span
                          role="separator"
                          aria-label="Drag to resize"
                          onPointerDown={(event) => startResize(key, event)}
                          className="absolute z-20 cursor-ew-resize rounded-sm bg-[#136AFB]"
                          style={{ right: -4 / zoom, top: 0, bottom: 0, width: 8 / zoom }}
                        />
                        <div
                          onClick={(event) => event.stopPropagation()}
                          className="absolute left-0 z-30 flex items-center gap-1 whitespace-nowrap rounded-lg bg-[#0b0d12] p-1 text-white shadow-lg"
                          style={{ bottom: "100%", marginBottom: 6 / zoom, zoom: 1 / zoom, fontSize: 13 }}
                        >
                          <button
                            type="button"
                            onClick={() => nudge(key, -1)}
                            aria-label="Smaller"
                            className="rounded p-1 hover:bg-white/20"
                          >
                            <Minus className="h-4 w-4" />
                          </button>
                          <span className="min-w-[4.5rem] text-center text-xs tabular-nums">
                            {size !== null ? `${toUnit(size, unit, base)} ${unit}` : "Auto"}
                          </span>
                          <button
                            type="button"
                            onClick={() => nudge(key, 1)}
                            aria-label="Larger"
                            className="rounded p-1 hover:bg-white/20"
                          >
                            <Plus className="h-4 w-4" />
                          </button>
                          {size !== null ? (
                            <button
                              type="button"
                              onClick={() => onSize(key, null)}
                              className="ml-1 rounded px-2 py-1 text-xs hover:bg-white/20"
                            >
                              Auto
                            </button>
                          ) : null}
                        </div>
                      </>
                    ) : null}
                  </div>
                );
              })}
            </div>
          </div>

          <div className="flex gap-4 opacity-60" style={{ paddingTop: `${print.patientSpaceBottom ?? DEFAULT_PATIENT_SPACE_BOTTOM}in` }}>
            <div className="w-[30%] space-y-2 border-r border-slate-200 pr-3">
              {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12].map((line) => (
                <div key={line} className="h-2 bg-slate-200" />
              ))}
            </div>
            <div className="flex-1 space-y-2">
              {[1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14].map((line) => (
                <div key={line} className="h-2 bg-slate-200" />
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
