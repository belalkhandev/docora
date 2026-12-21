"use client";

import { useEffect, useRef, useState } from "react";
import { Select } from "@/components/ui/select";
import { cn } from "@/lib/utils";

const inputClass =
  "h-11 w-full rounded-md border-0 px-3 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]";

const SPACE_UNITS = [
  { key: "in", label: "Inch", perMm: 1 / 25.4, digits: 2 },
  { key: "cm", label: "cm", perMm: 1 / 10, digits: 1 },
  { key: "mm", label: "mm", perMm: 1, digits: 0 },
  { key: "px", label: "px", perMm: 96 / 25.4, digits: 0 },
] as const;

type SpaceUnit = (typeof SPACE_UNITS)[number]["key"];

export const MAX_SPACE_MM = 120;

export function SpaceInput({ label, mm, onChange }: { label: string; mm: number; onChange: (mm: number) => void }) {
  const [unit, setUnit] = useState<SpaceUnit>("in");
  const definition = SPACE_UNITS.find((item) => item.key === unit) ?? SPACE_UNITS[0];
  const shown = (value: number) => String(Number((value * definition.perMm).toFixed(definition.digits)));
  const [text, setText] = useState(() => shown(mm));
  const typing = useRef(false);

  useEffect(() => {
    if (!typing.current) setText(shown(mm));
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
