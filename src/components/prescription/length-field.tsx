"use client";

import { useEffect, useRef, useState } from "react";
import { cn } from "@/lib/utils";
import { fromUnit, toUnit, unitDigits, type SizeUnit } from "@/lib/prescription/units";

interface LengthFieldProps {
  value: number | null;
  onChange: (inches: number | null) => void;
  unit: SizeUnit;
  base?: number;
  min?: number;
  max?: number;
  placeholder?: string;
  ariaLabel: string;
  className?: string;
  allowEmpty?: boolean;
}

export function LengthField({
  value,
  onChange,
  unit,
  base = 1,
  min = 0,
  max = 8,
  placeholder,
  ariaLabel,
  className,
  allowEmpty = false,
}: LengthFieldProps) {
  const shown = (inches: number | null) => (inches === null ? "" : String(toUnit(inches, unit, base)));
  const [text, setText] = useState(() => shown(value));
  const typing = useRef(false);

  useEffect(() => {
    if (!typing.current) setText(shown(value));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [value, unit, base]);

  return (
    <div className={cn("relative", className)}>
      <input
        type="number"
        min={0}
        step={unitDigits(unit) === 0 ? 1 : 0.05}
        value={text}
        placeholder={placeholder}
        aria-label={ariaLabel}
        onFocus={() => (typing.current = true)}
        onBlur={() => {
          typing.current = false;
          setText(shown(value));
        }}
        onChange={(event) => {
          setText(event.target.value);
          if (event.target.value === "") {
            if (allowEmpty) onChange(null);
            return;
          }
          const number = Number(event.target.value);
          if (Number.isFinite(number)) onChange(Math.min(max, Math.max(min, fromUnit(number, unit, base))));
        }}
        className="h-10 w-full rounded-md border-0 px-3 pr-9 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
      />
      <span className="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400">{unit}</span>
    </div>
  );
}
