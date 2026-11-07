"use client";

import { useEffect, useRef, useState, type CSSProperties } from "react";
import { cn } from "@/lib/utils";
import { Select } from "@/components/ui/select";

const PRESETS = [
  "3 days",
  "5 days",
  "7 days",
  "10 days",
  "14 days",
  "1 month",
  "2 months",
  "3 months",
  "6 months",
];

const REPEATS = ["once", "continue", "N/A"];

const UNITS = [
  { value: "day", plural: "days", label: "Days" },
  { value: "week", plural: "weeks", label: "Weeks" },
  { value: "month", plural: "months", label: "Months" },
  { value: "year", plural: "years", label: "Years" },
];

const PANEL_WIDTH = 340;
const PANEL_HEIGHT = 330;

interface DurationPickerProps {
  id?: string;
  value: string;
  onChange: (value: string) => void;
  ariaLabel: string;
  className?: string;
  style?: CSSProperties;
  variant?: "pad" | "field";
  repeats?: string[];
  placeholder?: string;
}

function format(count: string, unit: string) {
  if (!count) return "";
  const definition = UNITS.find((item) => item.value === unit) ?? UNITS[0];
  return `${count} ${Number(count) === 1 ? definition.value : definition.plural}`;
}

function parse(value: string) {
  const count = value.match(/\d+/)?.[0] ?? "";
  const unit = UNITS.find((item) => value.toLowerCase().includes(item.value))?.value ?? "day";
  return { count, unit };
}

export function DurationPicker({
  id,
  value,
  onChange,
  ariaLabel,
  className,
  style,
  variant = "pad",
  repeats = REPEATS,
  placeholder = "7 days",
}: DurationPickerProps) {
  const [open, setOpen] = useState(false);
  const [position, setPosition] = useState<CSSProperties>({});
  const [count, setCount] = useState("");
  const [unit, setUnit] = useState("day");
  const root = useRef<HTMLDivElement>(null);
  const input = useRef<HTMLInputElement>(null);

  function show() {
    const rect = input.current?.getBoundingClientRect();
    if (!rect) return;

    const margin = 12;
    // Vertical: below the field if it fits, otherwise above, otherwise wherever there is more room.
    const roomBelow = window.innerHeight - rect.bottom - margin;
    const roomAbove = rect.top - margin;
    const above = roomBelow < PANEL_HEIGHT && roomAbove > roomBelow;
    const top = above
      ? Math.max(margin, rect.top - PANEL_HEIGHT - 6)
      : Math.min(rect.bottom + 6, Math.max(margin, window.innerHeight - PANEL_HEIGHT - margin));
    // Horizontal: align left edges if it fits, otherwise align right edges, otherwise clamp to the screen.
    const fitsRight = rect.left + PANEL_WIDTH <= window.innerWidth - margin;
    const fitsLeft = rect.right - PANEL_WIDTH >= margin;
    const preferred = fitsRight || !fitsLeft ? rect.left : rect.right - PANEL_WIDTH;
    const left = Math.min(Math.max(margin, preferred), window.innerWidth - PANEL_WIDTH - margin);
    setPosition({ left, top, width: PANEL_WIDTH });
    const current = parse(value);
    setCount(current.count);
    setUnit(current.unit);
    setOpen(true);
  }

  useEffect(() => {
    if (!open) return;

    const outside = (event: MouseEvent) => {
      if (!root.current?.contains(event.target as Node)) setOpen(false);
    };
    const escape = (event: KeyboardEvent) => {
      if (event.key === "Escape") setOpen(false);
    };
    const dismiss = () => setOpen(false);
    document.addEventListener("mousedown", outside);
    window.addEventListener("keydown", escape);
    window.addEventListener("resize", dismiss);
    window.addEventListener("scroll", dismiss, true);

    return () => {
      document.removeEventListener("mousedown", outside);
      window.removeEventListener("keydown", escape);
      window.removeEventListener("resize", dismiss);
      window.removeEventListener("scroll", dismiss, true);
    };
  }, [open]);

  function pick(next: string) {
    onChange(next);
    setOpen(false);
  }

  function custom(nextCount: string, nextUnit: string) {
    setCount(nextCount);
    setUnit(nextUnit);
    onChange(format(nextCount, nextUnit));
  }

  const heading = "text-xs font-semibold text-slate-900";
  const chip = (active: boolean) =>
    cn(
      "rounded-md border px-1.5 py-1.5 text-center text-[13px] transition-colors",
      active
        ? "border-brand-600 bg-brand-50 font-medium text-brand-700"
        : "border-slate-200 text-slate-700 hover:border-slate-300 hover:bg-slate-50",
    );

  return (
    <div ref={root} className={className} style={style}>
      <input
        ref={input}
        id={id}
        readOnly
        value={value}
        placeholder={placeholder}
        aria-label={ariaLabel}
        aria-haspopup="dialog"
        onFocus={show}
        onClick={show}
        onKeyDown={(event) => {
          const current = value.match(/\d+/)?.[0] ?? "";
          if (/^[0-9]$/.test(event.key)) {
            if (!open) show();
            custom((current + event.key).replace(/^0+/, "").slice(0, 3), unit);
          }
          if (event.key === "Backspace") custom(current.slice(0, -1), unit);
        }}
        className={
          variant === "field"
            ? "h-9 w-full cursor-pointer rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-inset focus:ring-brand-600"
            : "cursor-pointer"
        }
      />

      {open ? (
        <div
          role="dialog"
          aria-label="Choose duration"
          style={position}
          className="rx-popover print:hidden fixed z-[60] rounded-lg bg-white p-3 text-[13px] shadow-[0_12px_32px_rgba(15,23,42,0.18)] ring-1 ring-slate-200"
        >
          <div className="flex items-baseline justify-between">
            <span className={heading}>Quick Select</span>
            <span className="text-[11px] text-slate-400">Choose a duration</span>
          </div>
          <div className="mt-1.5 grid grid-cols-3 gap-1.5">
            {PRESETS.map((preset) => (
              <button
                key={preset}
                type="button"
                onClick={() => pick(preset)}
                className={chip(value === preset)}
              >
                {preset}
              </button>
            ))}
          </div>

          {repeats.length > 0 ? (
          <div className="mt-3 border-t border-slate-100 pt-2.5">
            <span className={heading}>Repeat</span>
            <div className="mt-1.5 flex flex-wrap gap-1.5">
              {repeats.map((repeat) => (
                <button
                  key={repeat}
                  type="button"
                  onClick={() => pick(repeat)}
                  className={cn(chip(value === repeat), "rounded-full px-3 py-1 capitalize")}
                >
                  {repeat}
                </button>
              ))}
            </div>
          </div>
          ) : null}

          <div className="mt-3 border-t border-slate-100 pt-2.5">
            <span className={heading}>Custom Duration</span>
            <div className="mt-1.5 flex items-center gap-2">
              <div className="flex h-9 items-stretch overflow-hidden rounded-md border border-slate-200">
                <button
                  type="button"
                  aria-label="Decrease"
                  onClick={() => custom(String(Math.max(0, (Number(count) || 0) - 1)), unit)}
                  className="w-8 bg-slate-50 text-base text-slate-600 hover:bg-slate-100"
                >
                  −
                </button>
                <input
                  value={count}
                  onChange={(event) =>
                    custom(event.target.value.replace(/[^0-9]/g, "").slice(0, 3), unit)
                  }
                  inputMode="numeric"
                  placeholder="0"
                  aria-label="Duration amount"
                  className="w-14 border-x border-slate-200 text-center text-sm text-slate-900 focus:outline-none"
                />
                <button
                  type="button"
                  aria-label="Increase"
                  onClick={() => custom(String((Number(count) || 0) + 1), unit)}
                  className="w-8 bg-slate-50 text-base text-slate-600 hover:bg-slate-100"
                >
                  +
                </button>
              </div>
              <Select bare
                value={unit}
                onChange={(event) => custom(count, event.target.value)}
                aria-label="Duration unit"
                className="h-9 flex-1 rounded-md border border-slate-200 bg-white px-2 text-sm text-slate-700 focus:border-brand-600 focus:outline-none"
              >
                {UNITS.map((item) => (
                  <option key={item.value} value={item.value}>
                    {item.label}
                  </option>
                ))}
              </Select>
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}
