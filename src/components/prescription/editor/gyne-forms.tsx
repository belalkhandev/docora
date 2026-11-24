"use client";

import type { ReactNode } from "react";
import { DatePicker } from "@/components/ui/date-picker";
import { cn } from "@/lib/utils";
import type { RxBreastSide, RxFindings, RxGynaeExam, RxGynaeHistory } from "@/types/prescription";
import { SuggestInput, fieldClass, unitClass } from "./ui";
import { Field, Suffix, gridClass } from "./vitals-editor";

const selectClass = cn(fieldClass, "min-w-0");

const CYCLE_TYPES = [["regular", "Regular"], ["irregular", "Irregular"], ["menopause", "Menopause"], ["pregnant", "Pregnant"]];
const MARITAL = [["married", "Married"], ["unmarried", "Unmarried"], ["widowed", "Widowed"], ["divorced", "Divorced"], ["separated", "Separated"]];
const CONTRACEPTION = [
  ["barrier", "Barrier"], ["pill", "Pill"], ["injectable", "Injectable (Depo)"], ["iud", "IUD"], ["implant", "Implant"],
  ["natural", "Natural"], ["btl", "Tubal ligation"], ["vasectomy", "Vasectomy (partner)"], ["none", "None"],
];
const PRESENT_ABSENT = [["present", "Present"], ["absent", "Absent"]];
const NAD = [["nad", "NAD"], ["abnormal", "Abnormal"]];
const NORMAL = [["normal", "Normal"], ["abnormal", "Abnormal"]];
const POS_NEG = [["positive", "Positive"], ["negative", "Negative"]];
const WOUND = [["healthy", "Healthy"], ["infected", "Infected"]];

type Options = string[][];

function Card({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="rounded-lg bg-white p-4 ring-1 ring-slate-200">
      <h3 className="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{title}</h3>
      <div className={gridClass}>{children}</div>
    </section>
  );
}

function Choice({ label, value, onChange, options, className }: { label: string; value: string; onChange: (value: string) => void; options: Options; className?: string }) {
  return (
    <Field label={label} className={className}>
      <select value={value} onChange={(event) => onChange(event.target.value)} aria-label={label} className={selectClass}>
        <option value="">Select</option>
        {options.map(([key, text]) => (
          <option key={key} value={key}>
            {text}
          </option>
        ))}
      </select>
    </Field>
  );
}

function Text({ label, value, onChange, suffix, placeholder = "-", numeric = false, className }: { label: string; value: string; onChange: (value: string) => void; suffix?: string; placeholder?: string; numeric?: boolean; className?: string }) {
  return (
    <Field label={label} className={className}>
      <input
        value={value}
        onChange={(event) => onChange(numeric ? event.target.value.replace(/[^\d.]/g, "") : event.target.value)}
        placeholder={placeholder}
        inputMode={numeric ? "decimal" : undefined}
        aria-label={label}
        className={cn(fieldClass, "min-w-0")}
      />
      {suffix ? <Suffix>{suffix}</Suffix> : null}
    </Field>
  );
}

function Finding({ label, value, onChange, options, className }: { label: string; value: string; onChange: (value: string) => void; options: string[]; className?: string }) {
  return (
    <Field label={label} className={className}>
      <div className="w-full">
        <SuggestInput value={value} onChange={onChange} options={options} placeholder="Select or type" ariaLabel={label} />
      </div>
    </Field>
  );
}

function Check({ label, checked, onChange }: { label: string; checked: boolean; onChange: (checked: boolean) => void }) {
  return (
    <label className="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="h-4 w-4 rounded border-slate-300 accent-[#136AFB]" />
      {label}
    </label>
  );
}

const DAY = 86_400_000;

export function eddFromLmp(lmp: string) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(lmp)) return "";
  const date = new Date(`${lmp}T00:00:00Z`);
  return new Date(date.getTime() + 280 * DAY).toISOString().slice(0, 10);
}

export function GynaeHistoryForm({ value, onChange }: { value: RxGynaeHistory; onChange: (value: RxGynaeHistory) => void }) {
  const set = (key: keyof RxGynaeHistory, next: string) => onChange({ ...value, [key]: next });
  const digits = (key: keyof RxGynaeHistory, label: string, suffix?: string) => <Text label={label} value={value[key]} onChange={(next) => set(key, next.replace(/\D/g, ""))} suffix={suffix} numeric />;
  const summary = value.gravida || value.para_term || value.abortions || value.living_children
    ? `G${value.gravida || 0} P${value.para_term || 0}+${value.para_preterm || 0} A${value.abortions || 0} L${value.living_children || 0}`
    : "";

  function setLmp(lmp: string) {
    const auto = !value.edd || value.edd === eddFromLmp(value.lmp);
    onChange({ ...value, lmp, edd: auto ? eddFromLmp(lmp) : value.edd });
  }

  return (
    <div className="space-y-3">
      <Card title="Menstrual history">
        <Choice label="Menstrual cycle" value={value.cycle_type} onChange={(next) => set("cycle_type", next)} options={CYCLE_TYPES} />
        {digits("menstrual_days", "Period (MP)", "days")}
        {digits("cycle_days", "Cycle (MC)", "days")}
        {digits("menarche_age", "Menarche", "years")}
        {digits("menopause_age", "Menopause", "years")}
        <Field label="LMP">
          <DatePicker value={value.lmp || null} onChange={(date) => setLmp(date ?? "")} disableFuture placeholder="Last menstrual period" />
        </Field>
        <Field label="EDD (auto from LMP)">
          <DatePicker value={value.edd || null} onChange={(date) => set("edd", date ?? "")} placeholder="Expected delivery" />
        </Field>
        <Text label="Cycle note" value={value.cycle_note} onChange={(next) => set("cycle_note", next)} placeholder="Note" />
        <Text label="LMP note" value={value.lmp_note} onChange={(next) => set("lmp_note", next)} placeholder="Note" />
      </Card>
      <Card title="Obstetric history">
        <Choice label="Marital status" value={value.marital_status} onChange={(next) => set("marital_status", next)} options={MARITAL} />
        {digits("married_years", "Married for", "years")}
        {digits("married_months", "Months", "months")}
        {digits("gravida", "Gravida (G)")}
        {digits("para_term", "Para term (P)")}
        {digits("para_preterm", "Para preterm")}
        {digits("abortions", "Abortion (A)")}
        {digits("living_children", "Living children (L)")}
        <Text label="Age of last child" value={value.last_child_age} onChange={(next) => set("last_child_age", next)} placeholder="e.g. 3 years" />
        <Text label="Note" value={value.obstetric_note} onChange={(next) => set("obstetric_note", next)} placeholder="Note" className="col-span-full" />
        {summary ? <p className="col-span-full text-sm font-semibold text-slate-800">{summary}</p> : null}
      </Card>
      <Card title="Contraception">
        <Choice label="Method" value={value.contraception_method} onChange={(next) => set("contraception_method", next)} options={CONTRACEPTION} className="col-span-full" />
        <Text label="Note" value={value.contraception_note} onChange={(next) => set("contraception_note", next)} placeholder="Note" className="col-span-full" />
      </Card>
    </div>
  );
}

export function GynaeExamForm({ value, onChange, findings }: { value: RxGynaeExam; onChange: (value: RxGynaeExam) => void; findings: RxFindings }) {
  const set = (key: keyof RxGynaeExam, next: string) => onChange({ ...value, [key]: next });
  const text = (key: keyof RxGynaeExam, label: string, extra: { suffix?: string; numeric?: boolean; placeholder?: string; className?: string } = {}) => (
    <Text label={label} value={value[key]} onChange={(next) => set(key, next)} {...extra} />
  );
  const choice = (key: keyof RxGynaeExam, label: string, options: Options) => <Choice label={label} value={value[key]} onChange={(next) => set(key, next)} options={options} />;
  const finding = (key: keyof RxGynaeExam, label: string, kind: string) => <Finding label={label} value={value[key]} onChange={(next) => set(key, next)} options={findings[kind] ?? []} />;
  const sizeUnit = (sizeKey: keyof RxGynaeExam, unitKey: keyof RxGynaeExam, label: string) => (
    <Field label={label}>
      <input
        value={value[sizeKey]}
        onChange={(event) => set(sizeKey, event.target.value.replace(/[^\d.]/g, ""))}
        placeholder="-"
        inputMode="decimal"
        aria-label={label}
        className={cn(fieldClass, "min-w-0")}
      />
      <select value={value[unitKey]} onChange={(event) => set(unitKey, event.target.value)} aria-label={`${label} unit`} className={unitClass}>
        <option value="">-</option>
        <option value="week">Wks</option>
        <option value="cm">cm</option>
      </select>
    </Field>
  );

  return (
    <div className="space-y-3">
      <Card title="Pregnancy · per abdomen (PAE)">
        {text("sfh", "SFH", { suffix: "cm", numeric: true })}
        {choice("fetal_movement", "Fetal movement (FM)", PRESENT_ABSENT)}
        {choice("fhs_status", "FHS", PRESENT_ABSENT)}
        {text("fhs_rate", "FHS rate", { suffix: "bpm", numeric: true })}
        {finding("presentation", "Presentation", "presentation")}
      </Card>
      <Card title="Pregnancy · per vaginal (PVE)">
        {text("os", "OS")}
        {finding("cervix", "Cervix", "cervix")}
        {text("effacement", "Effacement")}
        {text("station", "Station")}
        {finding("membrane", "Membrane", "membrane")}
      </Card>
      <Card title="Gynae · per abdomen">
        {choice("abdomen_status", "Abdomen", NAD)}
        {sizeUnit("abdomen_uterus_size", "abdomen_uterus_unit", "Uterus size")}
        {text("abdomen_uterus_note", "Uterus note", { placeholder: "Note" })}
        {text("abdomen_lump", "Lump", { placeholder: "Describe lump", className: "col-span-full" })}
      </Card>
      <Card title="Gynae · per vaginal & speculum">
        {choice("pv_inspection", "PV inspection", NORMAL)}
        {finding("speculum_cervix", "Speculum cervix", "cervix")}
      </Card>
      <Card title="Bimanual examination">
        {sizeUnit("bimanual_uterus_size", "bimanual_uterus_unit", "Uterus size")}
        {text("bimanual_uterus_note", "Uterus note", { placeholder: "Note" })}
        {finding("fornices", "Fornices", "fornices")}
        {choice("cmt", "CMT", POS_NEG)}
        {choice("bleeding", "Bleeding", PRESENT_ABSENT)}
      </Card>
      <Card title="Abdominal wound">
        {choice("wound_status", "Wound", WOUND)}
        {text("wound_note", "Note", { placeholder: "Note", className: "col-span-full" })}
      </Card>
    </div>
  );
}

function BreastSideForm({ title, value, onChange, findings }: { title: string; value: RxBreastSide; onChange: (value: RxBreastSide) => void; findings: RxFindings }) {
  const set = <K extends keyof RxBreastSide>(key: K, next: RxBreastSide[K]) => onChange({ ...value, [key]: next });
  const check = (key: keyof RxBreastSide, label: string) => <Check label={label} checked={Boolean(value[key])} onChange={(next) => set(key, next as never)} />;
  const size = (key: "lump_size" | "node_size", unitKey: "lump_size_unit" | "node_size_unit", label: string) => (
    <Field label={label}>
      <input value={value[key]} onChange={(event) => set(key, event.target.value.replace(/[^\d.]/g, ""))} placeholder="-" inputMode="decimal" aria-label={label} className={cn(fieldClass, "min-w-0")} />
      <select value={value[unitKey]} onChange={(event) => set(unitKey, event.target.value)} aria-label={`${label} unit`} className={unitClass}>
        <option value="">-</option>
        <option value="mm">mm</option>
        <option value="cm">cm</option>
      </select>
    </Field>
  );
  const finding = (key: keyof RxBreastSide, label: string, kind: string) => (
    <Finding label={label} value={String(value[key])} onChange={(next) => set(key, next as never)} options={findings[kind] ?? []} />
  );

  return (
    <section className="min-w-0 space-y-3 rounded-lg bg-white p-4 ring-1 ring-slate-200">
      <h3 className="text-sm font-semibold text-slate-800">{title}</h3>
      {check("lump", "Lump present")}
      {value.lump ? (
        <div className="space-y-3 rounded bg-slate-50 p-3">
          <div>
            <p className="mb-1.5 text-xs font-medium text-slate-600">Position (quadrant)</p>
            <div className="grid max-w-[220px] grid-cols-2 gap-x-6 gap-y-1.5">
              {check("lump_uoq", "UOQ")}
              {check("lump_uiq", "UIQ")}
              {check("lump_loq", "LOQ")}
              {check("lump_liq", "LIQ")}
            </div>
          </div>
          <div className={gridClass}>
            {size("lump_size", "lump_size_unit", "Size")}
            {finding("margin", "Margin", "lump_margin")}
            {finding("temperature", "Local temperature", "lump_temperature")}
            {finding("skin", "Overlying skin", "lump_skin")}
            {finding("consistency", "Consistency", "lump_consistency")}
            {finding("mobility", "Mobility", "lump_mobility")}
          </div>
        </div>
      ) : null}
      <div>
        <p className="mb-1.5 text-xs font-medium text-slate-600">Nipple-areola complex</p>
        <div className="grid grid-cols-2 gap-x-6 gap-y-1.5">
          {check("nipple_retraction", "Retraction")}
          {check("nipple_erosion", "Erosion")}
          {check("nipple_crack", "Crack")}
          {check("nipple_discoloration", "Discoloration")}
        </div>
        <div className="mt-2">{finding("nipple_other", "Others", "nipple")}</div>
      </div>
      <div>
        <p className="mb-1.5 text-xs font-medium text-slate-600">Axillary lymph nodes</p>
        <div className="grid grid-cols-2 gap-x-6 gap-y-1.5">
          {check("node_pectoral", "Pectoral")}
          {check("node_medial", "Medial")}
          {check("node_lateral", "Lateral")}
          {check("node_apical", "Apical")}
        </div>
        <div className={cn("mt-2", gridClass)}>
          <Field label="Number">
            <input value={value.node_count} onChange={(event) => set("node_count", event.target.value.replace(/\D/g, ""))} placeholder="-" inputMode="numeric" aria-label="Number of nodes" className={cn(fieldClass, "min-w-0")} />
          </Field>
          {size("node_size", "node_size_unit", "Size")}
          <div className="col-span-full">{finding("lymph_other", "Others", "lymph")}</div>
        </div>
      </div>
      <Field label="Note">
        <input value={value.note} onChange={(event) => set("note", event.target.value)} placeholder="Note" aria-label={`${title} note`} className={cn(fieldClass, "min-w-0")} />
      </Field>
    </section>
  );
}

export function BreastExamForm({ value, onChange, findings }: { value: { left: RxBreastSide; right: RxBreastSide }; onChange: (value: { left: RxBreastSide; right: RxBreastSide }) => void; findings: RxFindings }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fill,minmax(18rem,1fr))] gap-3">
      <BreastSideForm title="Left breast" value={value.left} onChange={(left) => onChange({ ...value, left })} findings={findings} />
      <BreastSideForm title="Right breast" value={value.right} onChange={(right) => onChange({ ...value, right })} findings={findings} />
    </div>
  );
}

export function OtherExamForm({ value, onChange }: { value: string; onChange: (value: string) => void }) {
  return (
    <textarea
      rows={6}
      value={value}
      onChange={(event) => onChange(event.target.value)}
      placeholder="Other examination findings"
      aria-label="Other examination findings"
      maxLength={500}
      className="w-full resize-none rounded-md border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
    />
  );
}
