"use client";

import { useEffect, useState, type ReactNode } from "react";
import { RotateCcw } from "lucide-react";
import { DatePicker } from "@/components/ui/date-picker";
import { cn } from "@/lib/utils";
import { HISTORY_TABS, drugTitle, followUpText, type HistoryExtra } from "@/lib/prescription/content";
import type { BodyProfile } from "@/lib/prescription/body-metrics";
import { VitalsEditor } from "./vitals-editor";
import { BreastExamForm, GynaeExamForm, GynaeHistoryForm, OtherExamForm } from "./gyne-forms";
import {
  RX_CERTAINTIES,
  type CatalogDrug,
  type RxCertainty,
  type RxBodyMetrics,
  type RxComplaint,
  type RxContent,
  type RxDiagnosis,
  type RxExamination,
  type RxBreastExam,
  type RxFindings,
  type RxFollowUp,
  type RxGynaeExam,
  type RxGynaeHistory,
  type RxHistory,
  type RxHistoryItem,
  type RxHistoryKey,
  type RxInvestigation,
  type RxObservation,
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
  PanelTabs,
  fieldClass,
  type FocusRequest,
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
      <RowsArea height={height} area={remoteType}>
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

type ExamTab = "vitals" | "observation" | "general" | "gynae" | "breast" | "others";

export function ExaminationPanel({
  items,
  observations,
  vitals,
  bodyMetrics,
  gynaeExam,
  breastExam,
  profile,
  packs,
  findings,
  onChange,
  onObservationsChange,
  onVitalsChange,
  onGynaeExamChange,
  onBreastExamChange,
  focus,
  env,
}: {
  items: RxExamination[];
  observations: RxObservation[];
  vitals: RxVitals;
  bodyMetrics: RxBodyMetrics;
  gynaeExam: RxGynaeExam;
  breastExam: RxBreastExam;
  profile: BodyProfile;
  packs: string[];
  findings: RxFindings;
  onChange: (items: RxExamination[]) => void;
  onObservationsChange: (items: RxObservation[]) => void;
  onVitalsChange: (vitals: RxVitals, bodyMetrics: RxBodyMetrics) => void;
  onGynaeExamChange: (value: RxGynaeExam) => void;
  onBreastExamChange: (value: RxBreastExam) => void;
  focus?: FocusRequest | null;
  env: PanelEnv;
}) {
  const [tab, setTab] = useState<ExamTab>((focus?.tab as ExamTab | undefined) ?? "vitals");
  const gynae = packs.includes("gynecology");
  const tabs: { key: ExamTab; label: string }[] = [
    { key: "vitals", label: "Vitals & body metrics" },
    { key: "observation", label: "Observation" },
    { key: "general", label: "General examination" },
    ...(gynae
      ? [
          { key: "gynae" as const, label: "Gynae examination" },
          { key: "breast" as const, label: "Breast examination" },
          { key: "others" as const, label: "Others" },
        ]
      : []),
  ];

  useEffect(() => {
    if (focus?.tab) setTab(focus.tab as ExamTab);
  }, [focus?.nonce]); // eslint-disable-line react-hooks/exhaustive-deps

  return (
    <>
      <PanelTabs label="On examination" tabs={tabs} active={tab} onChange={setTab} />
      {tab === "vitals" ? <VitalsEditor vitals={vitals} metrics={bodyMetrics} profile={profile} onChange={onVitalsChange} /> : null}
      {tab === "observation" ? (
        <ListPanel
          items={observations}
          onChange={onObservationsChange}
          make={(text) => ({ text, note: "" })}
          suggestions={[]}
          remoteType="observation"
          placeholder="Write observation here…"
          nameWidth="w-[40%]"
          height="h-[260px]"
          renderExtra={(item, update) => (
            <div className="flex-1">
              <input
                value={item.note}
                onChange={(event) => update({ note: event.target.value })}
                placeholder="Note"
                aria-label="Observation note"
                className={fieldClass}
              />
            </div>
          )}
          draftExtra={<input disabled placeholder="Note" aria-hidden className={cn(fieldClass, "flex-1 bg-slate-50 text-slate-400")} />}
        />
      ) : null}
      {tab === "general" ? (
        <ListPanel
          items={items}
          onChange={onChange}
          make={(text) => ({ text, value: "" })}
          suggestions={env.presets.examinations}
          remoteType="examination"
          placeholder="Write examination finding…"
          nameWidth="w-[40%]"
          height="h-[260px]"
          renderExtra={(item, update) => (
            <div className="flex-1">
              <SuggestInput value={item.value} onChange={(value) => update({ value })} options={FINDING_VALUES} placeholder="Value" />
            </div>
          )}
          draftExtra={<input disabled placeholder="Value" aria-hidden className={cn(fieldClass, "flex-1 bg-slate-50 text-slate-400")} />}
        />
      ) : null}
      {gynae && tab === "gynae" ? <GynaeExamForm value={gynaeExam} onChange={onGynaeExamChange} findings={findings} /> : null}
      {gynae && tab === "breast" ? <BreastExamForm value={breastExam} onChange={onBreastExamChange} findings={findings} /> : null}
      {gynae && tab === "others" ? (
        <OtherExamForm value={gynaeExam.other_findings} onChange={(other_findings) => onGynaeExamChange({ ...gynaeExam, other_findings })} />
      ) : null}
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
  medications: ["Tablet Amdocal 5 mg", "Tab. Comet 500 mg", "Tablet Ecosprin 75mg"],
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

function HistoryExtraField({
  extra,
  value,
  onChange,
}: {
  extra: HistoryExtra;
  value: string;
  onChange: (value: string) => void;
}) {
  return (
    <div className={cn("shrink-0", extra.width)}>
      {extra.type === "date" ? (
        <DatePicker value={value || null} onChange={(date) => onChange(date ?? "")} disableFuture placeholder={extra.placeholder} />
      ) : extra.type === "select" ? (
        <select value={value} onChange={(event) => onChange(event.target.value)} aria-label={extra.placeholder} className={fieldClass}>
          <option value="">{extra.placeholder}</option>
          {extra.options?.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      ) : (
        <input value={value} onChange={(event) => onChange(event.target.value)} placeholder={extra.placeholder} aria-label={extra.placeholder} className={fieldClass} />
      )}
    </div>
  );
}

type HistoryTab = RxHistoryKey | "gynecology";

export function HistoryPanel({
  history,
  gynaeHistory,
  packs,
  onChange,
  onGynaeChange,
  focus,
}: {
  history: RxHistory;
  gynaeHistory: RxGynaeHistory;
  packs: string[];
  onChange: (history: RxHistory) => void;
  onGynaeChange: (value: RxGynaeHistory) => void;
  focus?: FocusRequest | null;
}) {
  const [tab, setTab] = useState<HistoryTab>((focus?.tab as HistoryTab | undefined) ?? HISTORY_TABS[0].key);

  useEffect(() => {
    if (focus?.tab) setTab(focus.tab as HistoryTab);
  }, [focus?.nonce]); // eslint-disable-line react-hooks/exhaustive-deps
  const [draft, setDraft] = useState("");
  const tabs: { key: HistoryTab; label: string }[] = [
    ...HISTORY_TABS.map(({ key, label }) => ({ key: key as HistoryTab, label })),
    ...(packs.includes("gynecology") ? [{ key: "gynecology" as const, label: "Gynecology" }] : []),
  ];
  const listTab: RxHistoryKey = tab === "gynecology" ? HISTORY_TABS[0].key : tab;
  const definition = HISTORY_TABS.find((item) => item.key === listTab) ?? HISTORY_TABS[0];
  const items = history[listTab] ?? [];
  const searchingDrugs = listTab === "medications";
  const drugs = useDrugOptions(draft, searchingDrugs);
  const drugTitles = drugs.map(drugTitle);
  const { update, remove } = useRows<RxHistoryItem>(items, (next) =>
    onChange({ ...history, [listTab]: next }),
  );

  function add(text: string) {
    const value = text.trim();
    if (!value || items.some((item) => item.text === value)) return;
    onChange({ ...history, [listTab]: [...items, { text: value, note: "" }] });
    setDraft("");
  }

  return (
    <>
      <PanelTabs
        label="Past history"
        tabs={tabs}
        active={tab}
        onChange={(next) => {
          setTab(next);
          setDraft("");
        }}
      />

      {tab === "gynecology" ? (
        <GynaeHistoryForm value={gynaeHistory} onChange={onGynaeChange} />
      ) : (
        <>
      {definition.printed === false ? (
        <p className="mb-2 px-1 text-xs text-slate-500">Saved for reference only. It is not printed on the prescription.</p>
      ) : null}

      <RowsArea height="min-h-[220px]" area="history">
        {items.map((item, index) => (
          <div key={`${listTab}-${index}`} className="flex items-start gap-2">
            <RowMarker />
            <div className="w-[28%] min-w-40">
              <SuggestInput
                value={item.text}
                onChange={(text) => update(index, { text })}
                options={historySuggestions[listTab]}
              />
            </div>
            {definition.extras.map((extra) => (
              <HistoryExtraField
                key={extra.key}
                extra={extra}
                value={item[extra.key] ?? ""}
                onChange={(next) => update(index, { [extra.key]: next })}
              />
            ))}
            <div className="min-w-32 flex-1">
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
          <div className="w-[28%] min-w-40">
            <SuggestInput
              autoFocus
              value={draft}
              onChange={setDraft}
              onCommit={add}
              options={
                searchingDrugs && drugTitles.length > 0
                  ? drugTitles.filter((option) => !items.some((item) => item.text === option))
                  : historySuggestions[listTab].filter((option) => !items.some((item) => item.text === option))
              }
              filter={!(searchingDrugs && drugTitles.length > 0)}
              describe={searchingDrugs ? (option) => drugs.find((drug) => drugTitle(drug) === option)?.generic : undefined}
              placeholder={searchingDrugs ? "Search medicine…" : `Add ${definition.label.toLowerCase()}…`}
            />
          </div>
          {definition.extras.map((extra) => (
            <div key={extra.key} className={cn("shrink-0", extra.width)}>
              <input disabled placeholder={extra.placeholder} aria-hidden className={cn(fieldClass, "bg-slate-50 text-slate-400")} />
            </div>
          ))}
          <div className="min-w-32 flex-1">
            <input disabled placeholder={definition.notePlaceholder} aria-hidden className={cn(fieldClass, "bg-slate-50 text-slate-400")} />
          </div>
          <DeleteButton onClick={() => undefined} disabled />
        </div>
      </RowsArea>
        </>
      )}
    </>
  );
}

export type { RxContent };
