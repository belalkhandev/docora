"use client";

import { Delete } from "lucide-react";
import { DOSE_FRACTIONS, formatFraction, hasFraction, toRaw } from "@/lib/prescription/fraction";
import { cn } from "@/lib/utils";

interface DoseKeypadProps {
  value: string;
  onChange: (value: string) => void;
  onDone: () => void;
}

const key =
  "flex h-9 items-center justify-center rounded-md border border-slate-200 bg-white text-sm font-medium text-slate-800 transition-colors hover:border-[#136AFB] hover:text-[#136AFB] active:bg-blue-50";

export function DoseKeypad({ value, onChange, onDone }: DoseKeypadProps) {
  const last = value.slice(-1);
  const partHasFraction = hasFraction(value.split("+").pop() ?? "");

  function digit(next: string) {
    onChange(value + next);
  }

  function fraction(raw: string) {
    if (!partHasFraction) onChange(value + raw);
  }

  function separator() {
    if (value && last !== "+") onChange(`${value}+`);
  }

  function slash() {
    if (/[0-9০-৯]$/.test(value) && !partHasFraction) onChange(`${value}/`);
  }

  return (
    <div className="space-y-1.5 border-b border-slate-100 px-3 pb-3 pt-2">
      <div className="grid grid-cols-6 gap-1.5">
        {DOSE_FRACTIONS.map((raw) => {
          const [top, bottom] = raw.split("/");

          return (
            <button key={raw} type="button" aria-label={`Fraction ${raw}`} onClick={() => fraction(raw)} className={cn(key, "text-base")}>
              {formatFraction(top, bottom)}
            </button>
          );
        })}
      </div>
      <div className="grid grid-cols-4 gap-1.5">
        {["7", "8", "9"].map((item) => (
          <button key={item} type="button" onClick={() => digit(item)} className={key}>
            {item}
          </button>
        ))}
        <button type="button" aria-label="Delete" onClick={() => onChange(toRaw(value).slice(0, -1))} className={key}>
          <Delete className="h-4 w-4" />
        </button>
        {["4", "5", "6"].map((item) => (
          <button key={item} type="button" onClick={() => digit(item)} className={key}>
            {item}
          </button>
        ))}
        <button type="button" aria-label="Plus" onClick={separator} className={key}>
          +
        </button>
        {["1", "2", "3"].map((item) => (
          <button key={item} type="button" onClick={() => digit(item)} className={key}>
            {item}
          </button>
        ))}
        <button type="button" aria-label="Fraction slash" onClick={slash} className={key}>
          /
        </button>
        <button type="button" onClick={() => digit("0")} className={cn(key, "col-span-2")}>
          0
        </button>
        <button
          type="button"
          onClick={onDone}
          className="col-span-2 flex h-9 items-center justify-center rounded-md bg-[#136AFB] text-sm font-semibold text-white hover:bg-[#0f57d1]"
        >
          Done
        </button>
      </div>
    </div>
  );
}
