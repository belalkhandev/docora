import { Input } from "@/components/ui/field";
import { capitalize, cn } from "@/lib/utils";
import type { FieldErrors } from "@/types/api";
import type { ScheduleDay } from "@/types/doctor";

interface ScheduleFieldsProps {
  value: ScheduleDay[];
  errors: FieldErrors;
  onChange: (value: ScheduleDay[]) => void;
}

export function ScheduleFields({ value, errors, onChange }: ScheduleFieldsProps) {
  const update = (index: number, patch: Partial<ScheduleDay>) =>
    onChange(value.map((item, i) => (i === index ? { ...item, ...patch } : item)));

  return (
    <ul className="divide-y divide-slate-100">
      {value.map((item, index) => {
        const error = errors[`schedule.${index}.closesAt`] ?? errors[`schedule.${index}.opensAt`];

        return (
          <li key={item.day} className="py-3 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
              <label className="flex w-36 cursor-pointer items-center gap-3">
                <input
                  type="checkbox"
                  checked={item.isOpen}
                  onChange={(event) => update(index, { isOpen: event.target.checked })}
                  className="peer sr-only"
                />
                <span
                  className={cn(
                    "relative h-5 w-9 shrink-0 rounded-full bg-slate-200 transition-colors",
                    "after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform",
                    "peer-checked:bg-brand-600 peer-checked:after:translate-x-4",
                    "peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600",
                  )}
                />
                <span className="text-sm font-medium text-slate-700">{capitalize(item.day)}</span>
              </label>
              {item.isOpen ? (
                <div className="flex items-center gap-2">
                  <Input
                    type="time"
                    value={item.opensAt}
                    onChange={(event) => update(index, { opensAt: event.target.value })}
                    aria-label={`${capitalize(item.day)} opening time`}
                    className="w-32"
                  />
                  <span className="text-sm text-slate-400">to</span>
                  <Input
                    type="time"
                    value={item.closesAt}
                    onChange={(event) => update(index, { closesAt: event.target.value })}
                    aria-label={`${capitalize(item.day)} closing time`}
                    className="w-32"
                  />
                </div>
              ) : (
                <span className="text-sm text-slate-400">Closed</span>
              )}
            </div>
            {error ? <p className="mt-1.5 text-xs text-rose-600">{error}</p> : null}
          </li>
        );
      })}
    </ul>
  );
}
