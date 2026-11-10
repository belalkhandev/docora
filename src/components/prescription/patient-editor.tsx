"use client";

import { useEffect, useLayoutEffect, useRef, useState } from "react";
import { GripVertical, Plus, Settings, Trash2, X } from "lucide-react";
import { Select } from "@/components/ui/select";
import {
  flattenRows,
  MAX_PATIENT_SPACE,
  moveField,
  patientDefinition,
  patientLabelOf,
  patientSpacingOf,
  patientWidthOf,
  sidesCss,
  testValue,
  unusedFields,
  ZERO_SIDES,
} from "@/lib/prescription/patient";
import { cn } from "@/lib/utils";
import {
  RX_MAX_PATIENT_ROWS,
  type RxPatientField,
  type RxPatientSides,
  type RxPrintLayout,
} from "@/types/prescription";
import { paperDims } from "./sheet";

type Drag = { row: number; index: number };

const field =
  "h-10 w-full rounded-md border-0 px-3 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]";

const SIDES = ["top", "right", "bottom", "left"] as const;

const inches = (mm: number) => mm / 25.4;

export const editorRowsOf = (print: Pick<RxPrintLayout, "patientFields" | "patientRows">): RxPatientField[][] =>
  print.patientRows?.length ? print.patientRows : [print.patientFields];

interface PatientEditorProps {
  print: RxPrintLayout;
  onChange: (patch: Partial<RxPrintLayout>) => void;
}

export function PatientEditor({ print, onChange }: PatientEditorProps) {
  const rows = editorRowsOf(print);
  const total = flattenRows(rows).length;
  const [selected, setSelected] = useState<RxPatientField | null>(null);
  const [open, setOpen] = useState<RxPatientField | null>(null);
  const [menu, setMenu] = useState<number | null>(null);
  const [drag, setDrag] = useState<Drag | null>(null);
  const [over, setOver] = useState<Drag | null>(null);

  const commit = (next: RxPatientField[][]) => onChange({ patientRows: next, patientFields: flattenRows(next) });

  const setLabel = (key: RxPatientField, value: string) => {
    const labels = { ...print.patientLabels };
    if (value) labels[key] = value;
    else delete labels[key];
    onChange({ patientLabels: labels });
  };

  const setWidth = (key: RxPatientField, value: number) =>
    onChange({ patientWidths: { ...print.patientWidths, [key]: Math.min(100, Math.max(5, Math.round(value) || 5)) } });

  const drop = (row: number, index: number) => {
    if (!drag) return;
    commit(moveField(rows, drag, { row, index }));
    setDrag(null);
    setOver(null);
  };

  return (
    <div className="grid gap-8 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
      <div className="xl:sticky xl:top-20 xl:h-[calc(100vh-7rem)] xl:self-start">
        <PatientPreview print={print} selected={selected} onSelect={setSelected} />
      </div>

      <div className="space-y-4">
        {rows.map((row, rowIndex) => (
          <section
            key={rowIndex}
            onDragOver={(event) => {
              if (!drag) return;
              event.preventDefault();
              setOver({ row: rowIndex, index: row.length });
            }}
            onDrop={(event) => {
              event.preventDefault();
              drop(rowIndex, row.length);
            }}
            className={cn(
              "rounded-xl border p-4 transition",
              over?.row === rowIndex ? "border-[#136AFB] bg-blue-50/40" : "border-slate-200",
            )}
          >
            <div className="mb-3 flex items-center justify-between">
              <p className="text-sm font-medium text-slate-700">Row {rowIndex + 1}</p>
              {rows.length > 1 ? (
                <button
                  type="button"
                  onClick={() => commit(rows.filter((_, index) => index !== rowIndex))}
                  aria-label={`Remove row ${rowIndex + 1}`}
                  className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-red-600"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              ) : null}
            </div>

            <div className="space-y-2">
              {row.map((key, index) => (
                <div
                  key={key}
                  onDragOver={(event) => {
                    if (!drag) return;
                    event.preventDefault();
                    event.stopPropagation();
                    setOver({ row: rowIndex, index });
                  }}
                  onDrop={(event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    drop(rowIndex, index);
                  }}
                  className={cn(
                    "relative flex items-center gap-2 rounded-lg bg-white px-2 py-1.5 ring-1 transition",
                    selected === key ? "ring-2 ring-[#136AFB]" : "ring-slate-200",
                    over?.row === rowIndex && over.index === index && drag && "border-t-2 border-[#136AFB]",
                    drag?.row === rowIndex && drag.index === index && "opacity-40",
                  )}
                >
                  <span
                    draggable
                    onDragStart={(event) => {
                      const item = (event.currentTarget as HTMLElement).parentElement;
                      if (item) event.dataTransfer.setDragImage(item, 16, 16);
                      event.dataTransfer.effectAllowed = "move";
                      setDrag({ row: rowIndex, index });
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
                    value={print.patientLabels[key] ?? ""}
                    onChange={(event) => setLabel(key, event.target.value)}
                    onFocus={() => setSelected(key)}
                    maxLength={30}
                    placeholder={patientDefinition(key).label}
                    aria-label={`Label for ${patientDefinition(key).label}`}
                    className={cn(field, "min-w-0 flex-1")}
                  />

                  <div className="relative w-24 shrink-0">
                    <input
                      type="number"
                      min={5}
                      max={100}
                      value={patientWidthOf(print, key)}
                      onChange={(event) => setWidth(key, Number(event.target.value))}
                      onFocus={() => setSelected(key)}
                      aria-label={`Width of ${patientLabelOf(print, key)}`}
                      className={cn(field, "pr-7")}
                    />
                    <span className="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400">
                      %
                    </span>
                  </div>

                  <button
                    type="button"
                    onClick={() => {
                      setSelected(key);
                      setOpen(open === key ? null : key);
                    }}
                    aria-label={`Settings for ${patientLabelOf(print, key)}`}
                    aria-expanded={open === key}
                    className={cn(
                      "rounded-md p-2 hover:bg-slate-100",
                      open === key ? "bg-slate-100 text-[#136AFB]" : "text-slate-500",
                    )}
                  >
                    <Settings className="h-[18px] w-[18px]" strokeWidth={1.7} />
                  </button>

                  <button
                    type="button"
                    disabled={total <= 1}
                    onClick={() => {
                      commit(rows.map((current) => current.filter((item) => item !== key)).filter((current) => current.length > 0));
                      if (selected === key) setSelected(null);
                      if (open === key) setOpen(null);
                    }}
                    aria-label={`Remove ${patientLabelOf(print, key)}`}
                    className="rounded-md p-2 text-slate-400 hover:bg-slate-100 hover:text-red-600 disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-slate-400"
                  >
                    <X className="h-[18px] w-[18px]" />
                  </button>

                  {open === key ? (
                    <FieldSettings print={print} field={key} onChange={onChange} onClose={() => setOpen(null)} />
                  ) : null}
                </div>
              ))}

              {row.length === 0 ? (
                <p className="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-center text-sm text-slate-400">
                  Drop a field here or add one
                </p>
              ) : null}
            </div>

            <AddField
              open={menu === rowIndex}
              unused={unusedFields(rows)}
              onToggle={() => setMenu(menu === rowIndex ? null : rowIndex)}
              onClose={() => setMenu(null)}
              onPick={(key) => {
                commit(rows.map((current, index) => (index === rowIndex ? [...current, key] : current)));
                setSelected(key);
                setMenu(null);
              }}
            />
          </section>
        ))}

        {rows.length < RX_MAX_PATIENT_ROWS ? (
          <button
            type="button"
            onClick={() => commit([...rows, []])}
            className="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 py-3 text-sm font-medium text-slate-600 hover:border-[#136AFB] hover:text-[#136AFB]"
          >
            <Plus className="h-4 w-4" /> Add row
          </button>
        ) : null}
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
    <div ref={root} className="relative mt-3">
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
  onChange,
  onClose,
}: {
  print: RxPrintLayout;
  field: RxPatientField;
  onChange: (patch: Partial<RxPrintLayout>) => void;
  onClose: () => void;
}) {
  const root = useRef<HTMLDivElement>(null);
  const spacing = patientSpacingOf(print, key);
  const definition = patientDefinition(key);

  useEffect(() => {
    const close = (event: MouseEvent) => {
      const target = event.target as Node;
      if (root.current?.contains(target)) return;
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

  const setSpacing = (group: "margin" | "padding", side: (typeof SIDES)[number], value: number) =>
    onChange({
      patientSpacing: {
        ...print.patientSpacing,
        [key]: {
          ...spacing,
          [group]: { ...spacing[group], [side]: Math.min(MAX_PATIENT_SPACE, Math.max(0, Number.isFinite(value) ? value : 0)) },
        },
      },
    });

  const setSample = (value: string) => onChange({ patientSamples: { ...print.patientSamples, [key]: value } });

  const sidesInputs = (group: "margin" | "padding", label: string) => (
    <div>
      <p className="mb-1.5 text-sm font-medium text-slate-700">{label}</p>
      <div className="grid grid-cols-4 gap-2">
        {SIDES.map((side) => (
          <label key={side} className="block text-center text-xs capitalize text-slate-500">
            {side}
            <input
              type="number"
              min={0}
              max={MAX_PATIENT_SPACE}
              step={0.05}
              value={spacing[group][side]}
              onChange={(event) => setSpacing(group, side, Number(event.target.value))}
              aria-label={`${label} ${side} in inches`}
              className={cn(field, "mt-1 px-1.5 text-center")}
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
                className={field}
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
            className={cn(field, "mt-1.5")}
          />
          {key === "age" ? <span className="mt-1 block text-xs font-normal text-slate-500">Always shown in years</span> : null}
        </label>
      )}

      {sidesInputs("margin", "Margin (in)")}
      {sidesInputs("padding", "Padding (in)")}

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

function PatientPreview({
  print,
  selected,
  onSelect,
}: {
  print: RxPrintLayout;
  selected: RxPatientField | null;
  onSelect: (field: RxPatientField | null) => void;
}) {
  const box = useRef<HTMLDivElement>(null);
  const [room, setRoom] = useState(0);
  const paper = paperDims(print);
  const contentIn = Math.max(1, inches(paper.width) - inches(print.margins.left) - inches(print.margins.right));
  const rows = editorRowsOf(print).filter((row) => row.length > 0);

  useLayoutEffect(() => {
    const element = box.current;
    if (!element) return;
    const measure = () => setRoom(element.clientWidth);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);

    return () => observer.disconnect();
  }, []);

  const zoom = room > 0 ? Math.max(0.3, (room - 8) / (contentIn * 96)) : 1;
  const badge = (value: number, tone: "margin" | "padding", style: React.CSSProperties) =>
    value > 0 ? (
      <span
        className={cn(
          "pointer-events-none absolute z-10 rounded px-1 font-semibold tabular-nums leading-none",
          tone === "margin" ? "bg-amber-500 text-white" : "bg-emerald-600 text-white",
        )}
        style={{ fontSize: `${10 / zoom}px`, padding: `${2 / zoom}px ${4 / zoom}px`, ...style }}
      >
        {value}
      </span>
    ) : null;

  return (
    <div className="flex h-full min-h-[560px] flex-col rounded-lg bg-slate-100 p-4">
      <div className="mb-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-slate-600">
        <span className="inline-flex items-center gap-2">
          <span className="h-3 w-3 rounded-sm bg-amber-300" /> Margin
        </span>
        <span className="inline-flex items-center gap-2">
          <span className="h-3 w-3 rounded-sm bg-emerald-300" /> Padding
        </span>
        <span className="ml-auto text-xs text-slate-500">
          Page width between margins: {Math.round(contentIn * 100) / 100} in
        </span>
      </div>

      <div ref={box} className="flex-1 overflow-y-auto">
        <div
          className="mx-auto bg-white shadow"
          style={{ width: `${contentIn}in`, zoom, fontSize: `${print.fontSize}pt`, lineHeight: 1.45 }}
        >
          <div className="flex justify-between gap-6 px-[0.5em] pb-[1.2em] pt-[1.2em] opacity-60">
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
            style={{ borderTop: "1px solid #475569", borderBottom: "1px solid #475569" }}
            className="px-[0.5em] py-[0.5em]"
            onClick={() => onSelect(null)}
          >
            {rows.map((row, rowIndex) => (
              <div key={rowIndex} className="flex flex-wrap">
                {row.map((key) => {
                  const spacing = patientSpacingOf(print, key);
                  const active = selected === key;

                  return (
                    <div
                      key={key}
                      onClick={(event) => {
                        event.stopPropagation();
                        onSelect(key);
                      }}
                      style={{
                        width: `${patientWidthOf(print, key)}%`,
                        padding: sidesCss(spacing.margin),
                        outline: active ? `${2 / zoom}px solid #136AFB` : `${1 / zoom}px dashed #cbd5e1`,
                        outlineOffset: 0,
                        background: hasSides(spacing.margin) ? "#fcd34d66" : undefined,
                      }}
                      className="relative min-w-0 cursor-pointer"
                    >
                      <div
                        style={{
                          padding: sidesCss(spacing.padding),
                          background: hasSides(spacing.padding) ? "#6ee7b755" : "#fff",
                        }}
                        className="break-words"
                      >
                        <b>{patientLabelOf(print, key)}:</b> {testValue(print, key) || "—"}
                      </div>
                      {badge(spacing.margin.top, "margin", { top: 0, left: "50%", transform: "translateX(-50%)" })}
                      {badge(spacing.margin.bottom, "margin", { bottom: 0, left: "50%", transform: "translateX(-50%)" })}
                      {badge(spacing.margin.left, "margin", { left: 0, top: "50%", transform: "translateY(-50%)" })}
                      {badge(spacing.margin.right, "margin", { right: 0, top: "50%", transform: "translateY(-50%)" })}
                      <span className="pointer-events-none absolute inset-0">
                        <span className="absolute" style={{ left: `${spacing.margin.left}in`, right: `${spacing.margin.right}in`, top: `${spacing.margin.top}in`, bottom: `${spacing.margin.bottom}in` }}>
                          {badge(spacing.padding.top, "padding", { top: 0, left: "50%", transform: "translateX(-50%)" })}
                          {badge(spacing.padding.bottom, "padding", { bottom: 0, left: "50%", transform: "translateX(-50%)" })}
                          {badge(spacing.padding.left, "padding", { left: 0, top: "50%", transform: "translateY(-50%)" })}
                          {badge(spacing.padding.right, "padding", { right: 0, top: "50%", transform: "translateY(-50%)" })}
                        </span>
                      </span>
                    </div>
                  );
                })}
              </div>
            ))}
          </div>

          <div className="flex gap-4 px-[0.5em] pt-[1em] opacity-60">
            <div className="w-1/3 space-y-2 border-r border-slate-200 pr-3">
              {[1, 2, 3, 4, 5, 6, 7, 8].map((line) => (
                <div key={line} className="h-2 bg-slate-200" />
              ))}
            </div>
            <div className="flex-1 space-y-2 pb-6">
              {[1, 2, 3, 4, 5, 6, 7, 8, 9].map((line) => (
                <div key={line} className="h-2 bg-slate-200" />
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

const hasSides = (sides: RxPatientSides) => SIDES.some((side) => (sides[side] ?? ZERO_SIDES[side]) > 0);
