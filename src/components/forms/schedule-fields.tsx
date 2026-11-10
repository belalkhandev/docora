import { Plus, X } from "lucide-react";
import { DatePicker } from "@/components/ui/date-picker";
import { capitalize, cn } from "@/lib/utils";
import type { FieldErrors } from "@/types/api";
import { MAX_SESSIONS, type ScheduleDay, type ScheduleSession } from "@/types/doctor";

interface ScheduleFieldsProps {
  value: ScheduleDay[];
  errors: FieldErrors;
  onChange: (value: ScheduleDay[]) => void;
}

function withSessions(day: ScheduleDay, sessions: ScheduleSession[]): ScheduleDay {
  const opens = sessions.map((session) => session.opensAt).filter(Boolean).sort();
  const closes = sessions.map((session) => session.closesAt).filter(Boolean).sort();

  return { ...day, sessions, opensAt: opens[0] ?? day.opensAt, closesAt: closes[closes.length - 1] ?? day.closesAt };
}

function nextSession(sessions: ScheduleSession[]): ScheduleSession {
  const last = sessions[sessions.length - 1];
  const hour = Math.min(Number(last?.closesAt.slice(0, 2) ?? 16) + 1, 21);
  const pad = (value: number) => String(value).padStart(2, "0");

  return { opensAt: `${pad(hour)}:00`, closesAt: `${pad(Math.min(hour + 2, 23))}:00`, limit: last?.limit ?? 20 };
}

export function ScheduleFields({ value, errors, onChange }: ScheduleFieldsProps) {
  const update = (index: number, next: ScheduleDay) => onChange(value.map((item, i) => (i === index ? next : item)));

  return (
    <ul className="divide-y divide-slate-100">
      {value.map((item, index) => {
        const prefix = `schedule.${index}.`;
        const error = Object.entries(errors).find(([key]) => key === `schedule.${index}` || key.startsWith(prefix))?.[1];
        const patch = (position: number, change: Partial<ScheduleSession>) =>
          update(index, withSessions(item, item.sessions.map((session, i) => (i === position ? { ...session, ...change } : session))));

        return (
          <li key={item.day} className="py-3 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-start gap-x-4 gap-y-2">
              <label className="flex h-10 w-36 cursor-pointer items-center gap-3">
                <input
                  type="checkbox"
                  checked={item.isOpen}
                  onChange={(event) => update(index, { ...item, isOpen: event.target.checked })}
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
                <div className="min-w-0 flex-1 space-y-2">
                  {item.sessions.map((session, position) => (
                    <div key={position} className="flex flex-wrap items-center gap-2">
                      <DatePicker
                        mode="time"
                        interval={5}
                        value={session.opensAt}
                        onChange={(next) => patch(position, { opensAt: next ?? "" })}
                        className="w-32"
                      />
                      <span className="text-sm text-slate-400">to</span>
                      <DatePicker
                        mode="time"
                        interval={5}
                        value={session.closesAt}
                        onChange={(next) => patch(position, { closesAt: next ?? "" })}
                        className="w-32"
                      />
                      <label className="flex items-center gap-2 text-sm text-slate-500">
                        <span className="sr-only">Patient limit for this session</span>
                        <input
                          type="number"
                          min={1}
                          max={500}
                          required
                          value={Number.isFinite(session.limit) && session.limit > 0 ? session.limit : ""}
                          onChange={(event) => patch(position, { limit: event.target.valueAsNumber || 0 })}
                          placeholder="Limit"
                          className="h-10 w-20 rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 outline-none focus:border-brand-600"
                        />
                        patients
                      </label>
                      {item.sessions.length > 1 ? (
                        <button
                          type="button"
                          onClick={() => update(index, withSessions(item, item.sessions.filter((_, i) => i !== position)))}
                          aria-label="Remove session"
                          className="flex h-8 w-8 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-rose-600"
                        >
                          <X className="h-4 w-4" />
                        </button>
                      ) : null}
                    </div>
                  ))}
                  {item.sessions.length < MAX_SESSIONS ? (
                    <button
                      type="button"
                      onClick={() => update(index, withSessions(item, [...item.sessions, nextSession(item.sessions)]))}
                      className="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 hover:text-brand-800"
                    >
                      <Plus className="h-3.5 w-3.5" />
                      Add session
                    </button>
                  ) : null}
                </div>
              ) : (
                <span className="flex h-10 items-center text-sm text-slate-400">Closed</span>
              )}
            </div>
            {error ? <p className="mt-1.5 text-xs text-rose-600">{error}</p> : null}
          </li>
        );
      })}
    </ul>
  );
}
