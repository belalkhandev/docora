import type { ReactNode } from "react";
import { cn } from "@/lib/utils";

export const panelClass = "rounded-2xl bg-white p-5 ring-1 ring-slate-200/70";
export const th = "px-4 py-2.5 text-left text-xs font-semibold text-slate-500";
export const td = "px-4 py-2.5 text-sm text-slate-700";
export const smallInput = "h-9 rounded-lg border border-slate-200 bg-white px-2 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 aria-invalid:border-rose-400";

export function PanelTitle({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
      <h2 className="font-semibold text-slate-900">{title}</h2>
      {children}
    </div>
  );
}

const tones = { plain: "text-slate-700", dark: "text-slate-900", amber: "text-amber-700", red: "text-rose-600", green: "text-emerald-700" };

export function SumRow({ label, value, className, tone = "plain", strong = false }: { label: ReactNode; value: ReactNode; className?: string; tone?: keyof typeof tones; strong?: boolean }) {
  return (
    <div className={cn("flex min-h-10 items-center justify-between gap-4 text-sm", tones[tone], strong ? "font-bold" : "font-medium", className)}>
      <span>{label}</span>
      <span className="tabular-nums">{value}</span>
    </div>
  );
}

export function Segments({ label, options, value, onChange }: { label: string; options: { value: string; label: string }[]; value: string; onChange: (value: string) => void }) {
  return (
    <div role="group" aria-label={label} className="flex flex-wrap gap-1.5">
      {options.map((option) => (
        <button
          key={option.value}
          type="button"
          aria-pressed={option.value === value}
          onClick={() => onChange(option.value)}
          className={cn("h-9 flex-1 whitespace-nowrap rounded-md px-2.5 text-xs font-semibold transition-colors", option.value === value ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-600 hover:bg-slate-200")}
        >
          {option.label}
        </button>
      ))}
    </div>
  );
}

export const initial = (name: string) => name.trim().charAt(0).toUpperCase() || "?";
