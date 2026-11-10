"use client";

import { useEffect, useRef, useState } from "react";
import {
  AlignLeft,
  Droplet,
  FlaskConical,
  Pill,
  Plus,
  Search,
  Syringe,
  Tablets,
  Trash2,
  X,
} from "lucide-react";
import { searchRxDrugs } from "@/actions/prescriptions";
import { drugTitle, emptyMedicine, emptyStep } from "@/lib/prescription/content";
import { cn } from "@/lib/utils";
import type { CatalogDrug, RxMedicine, RxMedicineStep, RxPresets } from "@/types/prescription";
import { DurationPicker } from "../duration-picker";
import {
  PresetPanels,
  SuggestInput,
  fieldClass,
  useAnchoredPanel,
  useOutside,
  useRows,
  type PanelOffset,
} from "./ui";

export function FormIcon({ form, className }: { form?: string | null; className?: string }) {
  const value = (form ?? "").toLowerCase();
  const Icon = /inj|infusion/.test(value)
    ? Syringe
    : /syp|susp|sol|liquid|elixir|emul/.test(value)
      ? FlaskConical
      : /drop/.test(value)
        ? Droplet
        : /supp/.test(value)
          ? Tablets
          : Pill;

  return <Icon strokeWidth={1.5} className={cn("h-[17px] w-[17px] shrink-0", className)} />;
}

interface MedicinePanelProps {
  items: RxMedicine[];
  onChange: (items: RxMedicine[]) => void;
  presets: RxPresets;
  onClose: () => void;
  offset: PanelOffset;
}

const stepId = (medicine: number, step: number) => `rx-med-${medicine}-step-${step}`;

/** Move to the next field of a medicine step; the duration field also opens its picker. */
function moveTo(id: string, open = false) {
  window.requestAnimationFrame(() => {
    const field = document.getElementById(id);
    if (!(field instanceof HTMLInputElement)) return;
    field.focus({ preventScroll: true });
    if (open) field.click();
  });
}

export function MedicinePanel({ items, onChange, presets, onClose, offset }: MedicinePanelProps) {
  const listRef = useRef<HTMLDivElement>(null);
  const { ref: panel, style: panelStyle } = useAnchoredPanel(offset);
  useOutside(panel, onClose);
  const { update, remove } = useRows(items, onChange);
  const [query, setQuery] = useState("");
  const [focused, setFocused] = useState(false);
  const [results, setResults] = useState<CatalogDrug[]>([]);
  const [noteOpen, setNoteOpen] = useState<number[]>([]);
  const names = items.map((item) => item.name);

  useEffect(() => {
    if (!query.trim()) return;
    const timer = window.setTimeout(async () => setResults(await searchRxDrugs(query)), 180);
    return () => window.clearTimeout(timer);
  }, [query]);

  useEffect(() => {
    const element = listRef.current;
    if (element) element.scrollTop = element.scrollHeight;
  }, [items.length]);

  function add(name: string, generic = "", custom = false, form = "") {
    const value = name.trim();
    if (!value || names.includes(value)) return;
    onChange([
      ...items,
      { ...emptyMedicine(), name: value, generic, ...(form ? { form } : {}), ...(custom ? { custom: true } : {}) },
    ]);
    setQuery("");
    setFocused(false);
  }

  function addDrug(drug: CatalogDrug) {
    add(drugTitle(drug), drug.generic, false, drug.form);
  }

  function setStep(index: number, stepIndex: number, patch: Partial<RxMedicineStep>) {
    update(index, {
      steps: items[index].steps.map((step, i) => (i === stepIndex ? { ...step, ...patch } : step)),
    });
  }

  const matches = query.trim() ? results : [];

  return (
    <div
      ref={panel}
      style={panelStyle}
      role="dialog"
      aria-label="Add medicine"
      className="z-40 max-h-[calc(100vh-1.5rem)] w-[892px] max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-md border border-slate-200 bg-white shadow-[0_12px_32px_rgba(15,23,42,0.14)] print:hidden"
    >
      <div className="border-b border-slate-200 bg-slate-50 px-4 py-2.5">
        <div className="flex items-center">
          <h1 className="mr-3 min-w-[110px] shrink-0 text-xs font-semibold uppercase tracking-[0.08em] text-slate-500">
            Add Medicine
          </h1>
          <div className="relative w-full max-w-[35rem]">
            <Search
              strokeWidth={1.6}
              className="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-500"
            />
            <input
              autoFocus
              value={query}
              onFocus={() => setFocused(true)}
              onChange={(event) => {
                setQuery(event.target.value);
                setFocused(true);
              }}
              onKeyDown={(event) => {
                if (event.key === "Enter" && matches[0]) {
                  event.preventDefault();
                  addDrug(matches[0]);
                }
              }}
              placeholder="Search by brand or generic name"
              aria-label="Search medicine"
              className="block h-10 w-full rounded-lg border border-slate-300 bg-white pl-10 pr-10 text-sm text-slate-900 placeholder:text-slate-500 focus:border-[#136AFB] focus:outline-none"
            />
            {query.length > 1 ? (
              <button
                type="button"
                onClick={() => add(query, "", true)}
                title="Add as custom medicine"
                aria-label="Add as custom medicine"
                className="absolute right-2 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full bg-[#136AFB] text-white ring ring-transparent hover:ring-blue-200"
              >
                <Plus className="h-4 w-4" />
              </button>
            ) : null}
            {focused && query.trim() ? (
              <div className="absolute z-30 mt-1 w-full rounded-lg bg-white shadow-lg">
                {matches.length > 0 ? (
                  <div className="thin-scrollbar max-h-[380px] overflow-y-auto rounded-lg">
                    {matches.map((drug) => {
                      const title = drugTitle(drug);
                      const added = names.includes(title);

                      return (
                        <div
                          key={title}
                          onClick={() => !added && addDrug(drug)}
                          className={cn(
                            "group grid w-full grid-cols-12 items-center border-b border-slate-100 px-3 py-2.5 text-sm",
                            added ? "cursor-not-allowed bg-slate-50" : "cursor-pointer hover:bg-slate-50",
                          )}
                        >
                          <div className="col-span-11 grid grid-cols-12 items-center">
                            <span
                              className={cn(
                                "col-span-6 mr-1 flex items-center gap-1.5 font-medium",
                                added ? "text-[#136AFB]" : "text-slate-900",
                              )}
                            >
                              <FormIcon form={drug.form} className="text-slate-700" />
                              {drug.form} {drug.brand} {drug.strength}
                            </span>
                            <span className="col-span-6 truncate text-sm text-[#136AFB]">{drug.generic}</span>
                          </div>
                          <button
                            type="button"
                            onClick={(event) => {
                              event.stopPropagation();
                              setQuery(drug.generic);
                            }}
                            title="Other brands of this generic"
                            className="col-span-1 ml-auto flex h-7 w-10 items-center justify-center rounded text-slate-500 hover:bg-slate-200"
                          >
                            <AlignLeft className="h-4 w-4" />
                          </button>
                        </div>
                      );
                    })}
                  </div>
                ) : (
                  <div className="rounded-lg py-8 text-center">
                    <Pill strokeWidth={1} className="mx-auto mb-4 h-12 w-12 text-slate-300" />
                    <h5 className="mb-1 text-2xl font-bold text-slate-900">No Medicine Found for {query}</h5>
                    <p className="mb-6 text-base text-slate-500">Click the below button to write it as a new medicine</p>
                    <button
                      type="button"
                      onClick={() => add(query, "", true)}
                      className="inline-flex items-center gap-2 rounded-md bg-[#136AFB] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0f57d1]"
                    >
                      <Plus className="h-[18px] w-[18px]" /> Create New Medicine
                    </button>
                  </div>
                )}
              </div>
            ) : null}
          </div>
          <button
            type="button"
            onClick={onClose}
            title="Close"
            aria-label="Close"
            className="-mr-1 ml-auto shrink-0 rounded p-0.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700"
          >
            <X className="h-[15px] w-[15px]" />
          </button>
        </div>
      </div>

      <div
        ref={listRef}
        className="thin-scrollbar relative h-[336px] divide-y divide-slate-200 overflow-y-scroll bg-white p-3"
      >
        {items.length === 0 ? (
          <p className="py-16 text-center text-sm text-slate-400">
            Search a medicine above or pick one from the suggestions below
          </p>
        ) : null}
        {items.map((medicine, index) => {
          const showNote = noteOpen.includes(index) || medicine.note.length > 0;

          return (
            <div key={index} className="pb-3 pt-2">
              <div className="mb-2 flex items-center justify-between">
                {!medicine.custom ? (
                  <div className="flex min-w-0 items-center gap-2">
                    <h5 className="truncate text-sm font-bold text-slate-800">
                      {index + 1}. {medicine.name || "Medicine"}
                    </h5>
                    {medicine.generic ? (
                      <span className="truncate text-xs text-slate-500">{medicine.generic}</span>
                    ) : null}
                  </div>
                ) : (
                  <div className="mr-3 flex w-full space-x-3">
                    <div className="flex w-2/3 items-start rounded-md ring-1 ring-slate-200">
                      <div className="flex h-9 items-center border-r border-slate-300 bg-white pl-2 pr-1">
                        <FormIcon form={medicine.name} className="text-slate-400" />
                      </div>
                      <input
                        value={medicine.name}
                        onChange={(event) => update(index, { name: event.target.value })}
                        placeholder="Medicine name and strength"
                        aria-label="Medicine name"
                        className="h-9 w-full flex-1 rounded-r-md border-0 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
                      />
                    </div>
                    <div className="w-1/3">
                      <input
                        value={medicine.generic}
                        onChange={(event) => update(index, { generic: event.target.value })}
                        placeholder="Generic Name"
                        aria-label="Generic name"
                        className={fieldClass}
                      />
                    </div>
                  </div>
                )}
                <div className="flex shrink-0 items-center gap-3">
                  <button
                    type="button"
                    onClick={() =>
                      setNoteOpen((current) =>
                        current.includes(index) ? current.filter((item) => item !== index) : [...current, index],
                      )
                    }
                    className="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-[#136AFB]"
                  >
                    {showNote ? "- Hide note" : "+ Add note"}
                  </button>
                  <span className="h-4 w-px bg-slate-200" />
                  <button
                    type="button"
                    onClick={() => remove(index)}
                    aria-label="Remove medicine"
                    className="rounded p-1 text-red-500 hover:bg-red-50"
                  >
                    <Trash2 className="h-4 w-4" />
                  </button>
                </div>
              </div>

              {medicine.steps.map((step, stepIndex) => (
                <div key={stepIndex} className="mb-2 grid grid-cols-[1fr_1fr_auto] gap-2">
                  <SuggestInput
                    id={`${stepId(index, stepIndex)}-frequency`}
                    value={step.frequency}
                    onChange={(frequency) => setStep(index, stepIndex, { frequency })}
                    onCommit={() => moveTo(`${stepId(index, stepIndex)}-instruction`)}
                    options={presets.doses}
                    remoteType="dose"
                    placeholder="Frequency"
                    autoFocus={medicine.steps.length === 1 && !step.frequency && index === items.length - 1}
                  />
                  <SuggestInput
                    id={`${stepId(index, stepIndex)}-instruction`}
                    value={step.instruction}
                    onChange={(instruction) => setStep(index, stepIndex, { instruction })}
                    onCommit={() => moveTo(`${stepId(index, stepIndex)}-duration`, true)}
                    options={presets.instructions}
                    remoteType="instruction"
                    placeholder="Instruction"
                  />
                  <div className="flex items-start">
                    <div className="w-36">
                      <DurationPicker
                        id={`${stepId(index, stepIndex)}-duration`}
                        variant="field"
                        repeats={["continue", "N/A"]}
                        placeholder="Duration"
                        ariaLabel={`Medicine ${index + 1} step ${stepIndex + 1} duration`}
                        value={step.duration}
                        onChange={(duration) => setStep(index, stepIndex, { duration })}
                      />
                    </div>
                    <div className="flex w-[64px] shrink-0 space-x-2 p-2">
                      <button
                        type="button"
                        title="Add another step, e.g. then 1+0+0"
                        aria-label="Add step"
                        onClick={() => update(index, { steps: [...medicine.steps, emptyStep(step.instruction)] })}
                        className={stepIndex === medicine.steps.length - 1 ? "" : "invisible"}
                      >
                        <Plus strokeWidth={1.5} className="h-6 w-6 text-slate-500" />
                      </button>
                      <button
                        type="button"
                        aria-label="Remove step"
                        disabled={medicine.steps.length === 1}
                        onClick={() => update(index, { steps: medicine.steps.filter((_, i) => i !== stepIndex) })}
                        className="disabled:opacity-30"
                      >
                        <X strokeWidth={1.5} className="h-6 w-6 text-slate-500" />
                      </button>
                    </div>
                  </div>
                </div>
              ))}
              {showNote ? (
                <input
                  value={medicine.note}
                  onChange={(event) => update(index, { note: event.target.value })}
                  placeholder="Note"
                  aria-label="Medicine note"
                  className={fieldClass}
                />
              ) : null}
            </div>
          );
        })}
      </div>

      <div className="border-t border-slate-200 bg-slate-50 px-4 pb-4">
        <PresetPanels
          suggestions={presets.medicines}
          selected={names}
          onPick={(name) => add(name)}
          chipVariant="medicine"
          renderChip={(name) => (
            <span className="inline-flex items-center gap-1.5">
              <FormIcon form={name} className="text-slate-800" />
              {name}
            </span>
          )}
        />
      </div>
    </div>
  );
}
