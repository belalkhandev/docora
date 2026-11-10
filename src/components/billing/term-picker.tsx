import { cn } from "@/lib/utils";
import { formatTaka } from "@/lib/billing";

interface TermPickerProps {
  months: number;
  onChange: (months: number) => void;
  monthly: number;
  max: number;
  columns?: 2 | 4;
}

export function TermPicker({ months, onChange, monthly, max, columns = 4 }: TermPickerProps) {
  const terms = [1, 3, 6, 12].filter((term) => term <= max);

  return (
    <div role="group" aria-label="Months to pay for" className={cn("grid gap-3", columns === 4 ? "grid-cols-2 sm:grid-cols-4" : "grid-cols-2")}>
      {terms.map((term) => {
        const active = term === months;

        return (
          <button
            key={term}
            type="button"
            aria-pressed={active}
            onClick={() => onChange(term)}
            className={cn(
              "rounded-xl border-2 px-4 py-3.5 text-left transition-colors",
              active ? "border-brand-600 bg-brand-50" : "border-slate-200 bg-white hover:border-slate-300",
            )}
          >
            <span className="flex items-baseline gap-1.5">
              <span className="text-2xl font-extrabold leading-none text-slate-900">{term}</span>
              <span className="text-sm font-semibold text-slate-600">{term === 1 ? "month" : "months"}</span>
            </span>
            <span className="mt-2.5 block text-sm font-bold text-brand-700">{monthly > 0 ? formatTaka(monthly * term) : "No plan picked"}</span>
          </button>
        );
      })}
    </div>
  );
}
