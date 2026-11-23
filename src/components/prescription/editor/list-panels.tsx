"use client";

import { useEffect, useState, type ReactNode } from "react";
import { RotateCcw } from "lucide-react";
import { DatePicker } from "@/components/ui/date-picker";
import { cn } from "@/lib/utils";
import { HISTORY_TABS, VITAL_FIELDS, drugTitle, followUpText } from "@/lib/prescription/content";
import {
  RX_CERTAINTIES,
  type CatalogDrug,
  type RxCertainty,
  type RxComplaint,
  type RxContent,
  type RxDiagnosis,
  type RxExamination,
  type RxFollowUp,
  type RxHistory,
  type RxHistoryItem,
  type RxHistoryKey,
  type RxInvestigation,
  type RxPresets,
  type RxVitals,
} from "@/types/prescription";
import { searchRxDrugs, type RxTermType } from "@/actions/prescriptions";
import { DurationPicker } from "../duration-picker";
import {
  DeleteButton,
  PresetPanels,
  RowMarker,
  RowsArea,
  SuggestInput,
  fieldClass,
  useRows,
} from "./ui";

export interface PanelEnv {
  presets: RxPresets;
}

interface ListPanelProps<T extends { text: string }> {
  items: T[];
  onChange: (items: T[]) => void;
  make: (text: string) => T;
  suggestions: string[];
  placeholder: string;
  nameWidth?: string;
  height?: string;
  renderExtra?: (item: T, update: (patch: Partial<T>) => void) => ReactNode;
  draftExtra?: ReactNode;
  valueOptions?: (item: T) => string[];
  remoteType?: RxTermType;
}

function ListPanel<T extends { text: string }>({
  items,
  onChange,
  make,
  suggestions,
  placeholder,
  nameWidth = "flex-1",
  height,
  renderExtra,
  draftExtra,
  remoteType,
}: ListPanelProps<T>) {
  const { update, remove } = useRows(items, onChange);
  const [draft, setDraft] = useState("");
  const names = items.map((item) => item.text);

  function add(text: string) {
    const value = text.trim();
    if (!value || names.includes(value)) return;
    onChange([...items, make(value)]);
    setDraft("");
  }

  return (
    <>
      <RowsArea height={height}>
        {items.map((item, index) => (
          <div key={index} className="flex items-start gap-2">
            <RowMarker />
            <div className={nameWidth}>
              <SuggestInput
                value={item.text}
                onChange={(text) => update(index, { text } as Partial<T>)}
                options={suggestions}
                remoteType={remoteType}
              />
            </div>
            {renderExtra?.(item, (patch) => update(index, patch))}
            <DeleteButton onClick={() => remove(index)} />
          </div>
        ))}
        <div className="flex items-start gap-2">
          <RowMarker draft />
          <div className={nameWidth}>
            <SuggestInput
              autoFocus
              value={draft}
              onChange={setDraft}
              onCommit={add}
              options={suggestions.filter((suggestion) => !names.includes(suggestion))}
              remoteType={remoteType}
              placeholder={placeholder}
            />
          </div>
          {draftExtra}
          <DeleteButton onClick={() => undefined} disabled />
        </div>
      </RowsArea>
      <PresetPanels suggestions={suggestions} selected={names} onPick={add} />
    </>
  );
}

const disabledField = (placeholder: string, className = "flex-1") => (
  <div className={className}>
    <input disabled placeholder={placeholder} aria-hidden className={cn(fieldClass, "bg-slate-50")} />
  </div>
);

export function ComplaintsPanel({
  items,
  onChange,
  env,
}: {
  items: RxComplaint[];
  onChange: (items: RxComplaint[]) => void;
  env: PanelEnv;
}) {
  return (
    <ListPanel
      items={items}
      onChange={onChange}
      make={(text) => ({ text, duration: "", note: "" })}
      suggestions={env.presets.complaints}
      remoteType="complaint"
      placeholder="Search..."
      nameWidth="w-[38%]"
      renderExtra={(item, update) => (
        <>
          <div className="w-[34%]">
            <DurationPicker
              variant="field"
              repeats={[]}
              placeholder="Duration"
              ariaLabel="Complaint duration"
              value={item.duration}
              onChange={(duration) => update({ duration })}
            />
          </div>
          <div className="flex-1">
            <input
              value={item.note}
              onChange={(event) => update({ note: event.target.value })}
              placeholder="Note"
              aria-label="Complaint note"
              className={fieldClass}
            />
          </div>
        </>
      )}
      draftExtra={
        <>
          <div className="w-[34%]">
            <DurationPicker variant="field" repeats={[]} placeholder="Duration" ariaLabel="Duration" value="" onChange={() => undefined} />
          </div>
          {disabledField("Note")}
        </>
      }
    />
  );
}

export function DiagnosisPanel({
  items,
  onChange,
  env,
}: {
  items: RxDiagnosis[];
  onChange: (items: RxDiagnosis[]) => void;
  env: PanelEnv;
}) {
  return (
    <ListPanel
      items={items}
      onChange={onChange}
      make={(text) => ({ text, certainty: "confirmed" as RxCertainty })}
      suggestions={env.presets.diagnoses}
      remoteType="diagnosis"
      placeholder="Write diagnosis…"
      renderExtra={(item, update) => (
        <div className="flex h-9 overflow-hidden rounded-md bg-white ring-1 ring-slate-200">
          {RX_CERTAINTIES.map((certainty) => (
            <button
              key={certainty}
              type="button"
              onClick={() => update({ certainty })}
              className={cn(
                "px-3 text-xs font-medium capitalize",
                item.certainty === certainty ? "bg-[#136AFB] text-white" : "text-slate-600 hover:bg-slate-50",
              )}
            >
              {certainty}
            </button>
          ))}
        </div>
      )}
    />
  );
}

export function InvestigationPanel({
  items,
  onChange,
  env,
}: {
  items: RxInvestigation[];
  onChange: (items: RxInvestigation[]) => void;
  env: PanelEnv;
}) {
  return (
    <ListPanel
      items={items}
      onChange={onChange}
      make={(text) => ({ text, instruction: "" })}
      suggestions={env.presets.investigations}
      remoteType="investigation"
      placeholder="Write investigation…"
      nameWidth="w-[38%]"
      renderExtra={(item, update) => (
        <input
          value={item.instruction}
          onChange={(event) => update({ instruction: event.target.value })}
          placeholder="Instruction, e.g. 12 hours fasting"
          aria-label="Investigation instruction"
          className={cn(fieldClass, "flex-1")}
        />
      )}
      draftExtra={<input disabled placeholder="Instruction" aria-hidden className={cn(fieldClass, "flex-1 bg-slate-50 text-slate-400")} />}
    />
  );
}

export function AdvicePanel({
  items,
  onChange,
  env,
}: {
  items: string[];
  onChange: (items: string[]) => void;
  env: PanelEnv;
}) {
  return (
    <ListPanel
      items={items.map((text) => ({ text }))}
      onChange={(next) => onChange(next.map((item) => item.text))}
      make={(text) => ({ text })}
      suggestions={env.presets.advices}
      remoteType="advice"
      placeholder="Write advice here…"
    />
  );
}

const FINDING_VALUES = ["Normal", "Absent", "Present", "Mild", "Moderate", "Severe", "Clear", "NAD"];

export function ExaminationPanel({
  items,
  vitals,
  onChange,
  onVitalsChange,
  env,
}: {
  items: RxExamination[];
  vitals: RxVitals;
  onChange: (items: RxExamination[]) => void;
  onVitalsChange: (vitals: RxVitals) => void;
  env: PanelEnv;
}) {
  return (
    <>
      <div className="mb-3 rounded bg-white p-3 ring-1 ring-slate-100">
        <div className="grid grid-cols-8 gap-2">
          {VITAL_FIELDS.map((field) => (
            <label key={field.key} className="text-xs font-medium text-slate-600">
              {field.label}
              <div className="relative mt-1">
                <input
                  value={vitals[field.key]}
                  onChange={(event) => onVitalsChange({ ...vitals, [field.key]: event.target.value })}
                  placeholder="-"
                  inputMode={field.key === "bp" ? "text" : "decimal"}
                  className={cn(fieldClass, "h-9 pr-9")}
                />
                <span className="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-[10px] text-slate-400">
                  {field.unit}
                </span>
              </div>
            </label>
          ))}
        </div>
      </div>
      <ListPanel
        items={items}
        onChange={onChange}
        make={(text) => ({ text, value: "" })}
        suggestions={env.presets.examinations}
        placeholder="Write examination finding…"
        nameWidth="w-[40%]"
        height="h-[200px]"
        renderExtra={(item, update) => (
          <div className="flex-1">
            <SuggestInput
              value={item.value}
              onChange={(value) => update({ value })}
              options={FINDING_VALUES}
              placeholder="Value"
            />
          </div>
        )}
        draftExtra={<input disabled placeholder="Value" aria-hidden className={cn(fieldClass, "flex-1 bg-slate-50 text-slate-400")} />}
      />
    </>
  );
}

const QUICK_FOLLOW_UPS: { value: string; unit: RxFollowUp["unit"] }[] = [
  { value: "7", unit: "day" },
  { value: "10", unit: "day" },
  { value: "15", unit: "day" },
  { value: "1", unit: "month" },
  { value: "2", unit: "month" },
  { value: "3", unit: "month" },
  { value: "6", unit: "month" },
];

const emptyFollowUp = (): RxFollowUp => ({ mode: "none", value: "", unit: "week", date: "", advices: [] });

function afterText(value: string, unit: RxFollowUp["unit"]) {
  return `${value} ${Number(value) === 1 ? unit : `${unit}s`}`;
}

export function FollowUpPanel({
  value,
  onChange,
  onClose,
}: {
  value: RxFollowUp;
  onChange: (value: RxFollowUp) => void;
  onClose: () => void;
}) {
  const isQuick = (quick: (typeof QUICK_FOLLOW_UPS)[number]) =>
    value.mode === "after" && value.value === quick.value && value.unit === quick.unit;
  const chip = (active: boolean) =>
    cn(
      "rounded-full px-4 py-1.5 text-sm font-medium ring-1",
      active
        ? "bg-[#136AFB] text-white ring-[#136AFB]"
        : "bg-white text-slate-700 ring-slate-200 hover:ring-[#136AFB]",
    );
  const parsed = value.mode === "after" && value.value ? afterText(value.value, value.unit) : "";

  return (
    <>
      <div className="space-y-4 rounded-md border border-slate-200 bg-slate-50 p-4">
        <div className="flex flex-wrap gap-2">
          {QUICK_FOLLOW_UPS.map((quick) => (
            <button
              key={`${quick.value}${quick.unit}`}
              type="button"
              onClick={() => onChange({ ...value, mode: "after", value: quick.value, unit: quick.unit, date: "" })}
              className={chip(isQuick(quick))}
            >
              {followUpText({ ...emptyFollowUp(), mode: "after", value: quick.value, unit: quick.unit })}
            </button>
          ))}
          <button
            type="button"
            onClick={() => onChange({ ...value, mode: "as_needed", value: "", date: "" })}
            className={chip(value.mode === "as_needed")}
          >
            As needed
          </button>
        </div>
        <div className="flex items-center gap-3 text-sm text-slate-700">
          <span>within</span>
          <div className="w-48">
            <DurationPicker
              variant="field"
              repeats={[]}
              placeholder="Duration"
              ariaLabel="Follow-up duration"
              value={parsed}
              onChange={(next) => {
                const count = next.match(/\d+/)?.[0] ?? "";
                const unit = (["day", "week", "month"] as const).find((item) => next.toLowerCase().includes(item));
                if (count && unit) onChange({ ...value, mode: "after", value: count, unit, date: "" });
              }}
            />
          </div>
          <span>or</span>
          <DatePicker
            className="w-56"
            value={value.mode === "date" ? value.date : null}
            onChange={(next) =>
              onChange({
                ...value,
                mode: next ? "date" : "none",
                date: next ?? "",
                value: "",
              })
            }
            disablePast
            placeholder="Follow-up date"
          />
        </div>
        <textarea
          rows={2}
          value={value.advices.join("\n")}
          onChange={(event) => onChange({ ...value, advices: event.target.value.split("\n") })}
          placeholder="Follow-up advice, one per line, e.g. come with reports"
          aria-label="Follow-up advice"
          className="w-full resize-none rounded-md border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
        />
      </div>
      <div className="mt-3 flex justify-end gap-2">
        <button
          type="button"
          onClick={() => onChange(emptyFollowUp())}
          className="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm text-slate-700"
        >
          <RotateCcw className="h-3.5 w-3.5" /> Clear
        </button>
        <button type="button" onClick={onClose} className="rounded-md bg-[#136AFB] px-5 py-2 text-sm font-semibold text-white">
          Done
        </button>
      </div>
    </>
  );
}

const historySuggestions: Record<RxHistoryKey, string[]> = {
  conditions: ["Hypertension", "Type 2 diabetes mellitus", "Asthma", "Ischaemic heart disease", "Hypothyroidism"],
  medications: ["Tab. Amdocal 5 mg", "Tab. Comet 500 mg", "Tab. Ecosprin 75 mg"],
  investigations: ["CBC", "Blood sugar (fasting)", "HbA1c", "ECG", "Chest X-ray", "Lipid profile", "Serum creatinine", "Urine R/E"],
  family: ["Hypertension", "Diabetes", "Heart disease", "Cancer", "Stroke"],
  lifestyle: ["Smoker", "Non-smoker", "Alcohol use", "Sedentary", "Regular exercise", "Vegetarian"],
  surgeries: ["Appendicectomy", "Cholecystectomy", "C-section", "Hernia repair"],
  allergies: ["Penicillin", "Sulfa drugs", "Aspirin", "NSAIDs", "Dust", "Egg", "Peanut"],
};

function useDrugOptions(term: string, enabled: boolean) {
  const [drugs, setDrugs] = useState<CatalogDrug[]>([]);

  useEffect(() => {
    if (!enabled || term.trim().length < 2) {
      setDrugs([]);
      return;
    }

    let cancelled = false;
    const timer = window.setTimeout(async () => {
      const found = await searchRxDrugs(term);
      if (!cancelled) setDrugs(found);
    }, 180);

    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [term, enabled]);

  return drugs;
}

export function HistoryPanel({
  history,
  onChange,
}: {
  history: RxHistory;
  onChange: (history: RxHistory) => void;
}) {
  const [tab, setTab] = useState<RxHistoryKey>(HISTORY_TABS[0].key);
  const [draft, setDraft] = useState("");
  const definition = HISTORY_TABS.find((item) => item.key === tab) ?? HISTORY_TABS[0];
  const items = history[tab] ?? [];
  const searchingDrugs = tab === "medications";
  const drugs = useDrugOptions(draft, searchingDrugs);
  const drugTitles = drugs.map(drugTitle);
  const { update, remove } = useRows<RxHistoryItem>(items, (next) =>
    onChange({ ...history, [tab]: next }),
  );

  function add(text: string) {
    const value = text.trim();
    if (!value || items.some((item) => item.text === value)) return;
    onChange({ ...history, [tab]: [...items, { text: value, note: "" }] });
    setDraft("");
  }

  return (
    <>
      <div
        role="tablist"
        aria-label="Past history"
        className="thin-scrollbar mb-3 flex gap-6 overflow-x-auto border-b border-slate-200 px-1"
      >
        {HISTORY_TABS.map((item) => (
          <button
            key={item.key}
            type="button"
            role="tab"
            aria-selected={item.key === tab}
            onClick={() => {
              setTab(item.key);
              setDraft("");
            }}
            className={cn(
              "-mb-px shrink-0 whitespace-nowrap border-b-2 px-0.5 pb-2.5 pt-1.5 text-sm font-medium transition-colors",
              item.key === tab
                ? "border-[#136AFB] text-[#136AFB]"
                : "border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800",
            )}
          >
            {item.label}
          </button>
        ))}
      </div>

      {definition.printed === false ? (
        <p className="mb-2 px-1 text-xs text-slate-500">Saved for reference only. It is not printed on the prescription.</p>
      ) : null}

      <RowsArea height="min-h-[220px]">
        {items.map((item, index) => (
          <div key={`${tab}-${index}`} className="flex items-start gap-2">
            <RowMarker />
            <div className="w-[40%]">
              <SuggestInput
                value={item.text}
                onChange={(text) => update(index, { text })}
                options={historySuggestions[tab]}
              />
            </div>
            <div className="flex-1">
              <input
                value={item.note}
                onChange={(event) => update(index, { note: event.target.value })}
                placeholder={definition.notePlaceholder}
                aria-label={`${definition.label} note`}
                className={fieldClass}
              />
            </div>
            <DeleteButton onClick={() => remove(index)} />
          </div>
        ))}
        <div className="flex items-start gap-2">
          <RowMarker draft />
          <div className="w-[40%]">
            <SuggestInput
              autoFocus
              value={draft}
              onChange={setDraft}
              onCommit={add}
              options={
                searchingDrugs && drugTitles.length > 0
                  ? drugTitles.filter((option) => !items.some((item) => item.text === option))
                  : historySuggestions[tab].filter((option) => !items.some((item) => item.text === option))
              }
              filter={!(searchingDrugs && drugTitles.length > 0)}
              describe={searchingDrugs ? (option) => drugs.find((drug) => drugTitle(drug) === option)?.generic : undefined}
              placeholder={searchingDrugs ? "Search medicine…" : `Add ${definition.label.toLowerCase()}…`}
            />
          </div>
          <div className="flex-1">
            <input disabled placeholder={definition.notePlaceholder} aria-hidden className={cn(fieldClass, "bg-slate-50 text-slate-400")} />
          </div>
          <DeleteButton onClick={() => undefined} disabled />
        </div>
      </RowsArea>
    </>
  );
}

export type { RxContent };
