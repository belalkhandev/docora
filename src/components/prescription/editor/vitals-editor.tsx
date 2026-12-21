"use client";

import type { ReactNode } from "react";
import { cn } from "@/lib/utils";
import { calculateBodyMetrics, type BodyProfile } from "@/lib/prescription/body-metrics";
import { RX_ACTIVITY_LEVELS, type RxBodyMetrics, type RxVitals } from "@/types/prescription";
import { fieldClass, unitClass } from "./ui";

const ACTIVITY_LABELS: Record<string, string> = {
  sedentary: "Sedentary",
  light: "Lightly active",
  moderate: "Moderately active",
  very: "Very active",
  extra: "Extra active",
};

const selectClass = unitClass;

export const gridClass = "grid grid-cols-[repeat(auto-fill,minmax(11.5rem,1fr))] gap-3";

export function Field({ label, children, className }: { label: string; children: ReactNode; className?: string }) {
  return (
    <div className={cn("min-w-0 text-xs font-medium text-slate-600", className)}>
      <span className="block">{label}</span>
      <div className="mt-1 flex items-center gap-1.5">{children}</div>
    </div>
  );
}

export function Suffix({ children }: { children: ReactNode }) {
  return <span className="shrink-0 whitespace-nowrap text-[11px] text-slate-400">{children}</span>;
}

function Tile({ label, value, unit, hint }: { label: string; value: string; unit?: string; hint?: string }) {
  return (
    <div className="rounded-md bg-slate-50 px-3 py-2">
      <p className="text-[11px] font-medium text-slate-500">{label}</p>
      <p className="mt-0.5 text-sm font-semibold text-slate-900">
        {value || "-"}
        {value && unit ? <span className="ml-1 text-[11px] font-normal text-slate-400">{unit}</span> : null}
        {value && hint ? <span className="ml-1.5 text-[11px] font-medium text-[#136AFB]">{hint}</span> : null}
      </p>
    </div>
  );
}

export function VitalsFields({ vitals, onChange }: { vitals: RxVitals; onChange: (vitals: RxVitals) => void }) {
  const [systolic = "", diastolic = ""] = vitals.bp.split("/");

  function setVital(key: keyof RxVitals, value: string) {
    onChange({ ...vitals, [key]: value });
  }

  function setPressure(nextSystolic: string, nextDiastolic: string) {
    setVital("bp", nextSystolic || nextDiastolic ? `${nextSystolic}/${nextDiastolic}` : "");
  }

  const number = (key: keyof RxVitals, placeholder = "-") => (
    <input
      value={vitals[key]}
      onChange={(event) => setVital(key, event.target.value)}
      placeholder={placeholder}
      aria-label={String(key)}
      inputMode="decimal"
      className={cn(fieldClass, "min-w-0")}
    />
  );

  return (
    <div className={gridClass}>
      <Field label="Blood pressure">
        <input
          value={systolic}
          onChange={(event) => setPressure(event.target.value, diastolic)}
          placeholder="Sys"
          inputMode="numeric"
          aria-label="Systolic"
          className={cn(fieldClass, "min-w-0")}
        />
        <span className="text-slate-400">/</span>
        <input
          value={diastolic}
          onChange={(event) => setPressure(systolic, event.target.value)}
          placeholder="Dia"
          inputMode="numeric"
          aria-label="Diastolic"
          className={cn(fieldClass, "min-w-0")}
        />
      </Field>
      <Field label="Heart rate">
        {number("pulse")}
        <Suffix>BPM</Suffix>
      </Field>
      <Field label="Temperature">
        {number("temperature")}
        <select value={vitals.temperature_unit} onChange={(event) => setVital("temperature_unit", event.target.value)} aria-label="Temperature unit" className={selectClass}>
          <option value="f">°F</option>
          <option value="c">°C</option>
        </select>
      </Field>
      <Field label="SpO₂">
        {number("spo2")}
        <Suffix>%</Suffix>
      </Field>
      <Field label="Weight">
        {number("weight")}
        <select value={vitals.weight_unit} onChange={(event) => setVital("weight_unit", event.target.value)} aria-label="Weight unit" className={selectClass}>
          <option value="kg">kg</option>
          <option value="lb">lb</option>
        </select>
      </Field>
      <Field label="Height">
        {number("height")}
        <select value={vitals.height_unit} onChange={(event) => setVital("height_unit", event.target.value)} aria-label="Height unit" className={selectClass}>
          <option value="cm">cm</option>
          <option value="in">in</option>
        </select>
      </Field>
      <Field label="Respiratory rate">
        {number("rr")}
        <Suffix>/min</Suffix>
      </Field>
      <Field label="RBS">
        {number("rbs")}
        <Suffix>mmol/L</Suffix>
      </Field>
    </div>
  );
}

export function VitalsEditor({
  vitals,
  metrics,
  profile,
  onChange,
}: {
  vitals: RxVitals;
  metrics: RxBodyMetrics;
  profile: BodyProfile;
  onChange: (vitals: RxVitals, metrics: RxBodyMetrics) => void;
}) {
  function commit(nextVitals: RxVitals, nextMetrics: RxBodyMetrics = metrics) {
    onChange(nextVitals, calculateBodyMetrics(nextVitals, nextMetrics, profile));
  }

  return (
    <div className="mb-3 space-y-4 rounded-lg bg-white p-4 ring-1 ring-slate-200">
      <VitalsFields vitals={vitals} onChange={(next) => commit(next)} />

      <div className={cn(gridClass, "border-t border-slate-100 pt-3")}>
        <Field label="Activity level">
          <select
            value={metrics.activity_level}
            onChange={(event) => commit(vitals, { ...metrics, activity_level: event.target.value })}
            aria-label="Activity level"
            className={fieldClass}
          >
            <option value="">Select activity level</option>
            {RX_ACTIVITY_LEVELS.map((level) => (
              <option key={level} value={level}>
                {ACTIVITY_LABELS[level]}
              </option>
            ))}
          </select>
        </Field>
        <Field label="Extra calories">
          <input
            value={metrics.extra_calories}
            onChange={(event) => commit(vitals, { ...metrics, extra_calories: event.target.value.replace(/[^\d-]/g, "") })}
            placeholder="+/-"
            inputMode="numeric"
            className={cn(fieldClass, "min-w-0")}
          />
          <Suffix>kcal</Suffix>
        </Field>
        <Field label="Ideal weight unit">
          <select
            value={metrics.ideal_weight_unit}
            onChange={(event) => commit(vitals, { ...metrics, ideal_weight_unit: event.target.value })}
            aria-label="Ideal weight unit"
            className={fieldClass}
          >
            <option value="kg">kg</option>
            <option value="lb">lb</option>
          </select>
        </Field>
      </div>

      <div className="grid grid-cols-[repeat(auto-fill,minmax(8.5rem,1fr))] gap-2">
        <Tile label="BMI" value={metrics.bmi} hint={metrics.bmi_category} />
        <Tile label="BSA" value={metrics.bsa} unit="m²" />
        <Tile label="BMR" value={metrics.bmr} unit="kcal" />
        <Tile label="TDEE" value={metrics.tdee} unit="kcal" />
        <Tile label="Ideal weight" value={metrics.ideal_weight} unit={metrics.ideal_weight_unit} />
        <Tile label="Ideal BMI" value={metrics.ideal_bmi} />
        <Tile label="Target daily calories" value={metrics.target_calories} unit="kcal" />
      </div>
    </div>
  );
}
