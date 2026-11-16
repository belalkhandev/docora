import { Copy, Plus, Trash2, Users } from "lucide-react";
import { DatePicker } from "@/components/ui/date-picker";
import { Switch } from "@/components/ui/switch";
import { capitalize, cn } from "@/lib/utils";
import type { FieldErrors } from "@/types/api";
import { MAX_SESSIONS, type ScheduleDay, type ScheduleSession } from "@/types/doctor";

interface ScheduleFieldsProps {
  value: ScheduleDay[];
  errors: FieldErrors;
  onChange: (value: ScheduleDay[]) => void;
  slotMinutes?: number;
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

function minutesOf(time: string) {
  const [hours, minutes] = time.split(":").map(Number);

  return Number.isFinite(hours) && Number.isFinite(minutes) ? hours * 60 + minutes : null;
}

function capacity(session: ScheduleSession, slotMinutes?: number) {
  const opens = minutesOf(session.opensAt);
  const closes = minutesOf(session.closesAt);
  if (!slotMinutes || opens === null || closes === null || closes <= opens) return null;

  return Math.floor((closes - opens) / slotMinutes);
}

export function ScheduleFields({ value, errors, onChange, slotMinutes }: ScheduleFieldsProps) {
  const update = (index: number, next: ScheduleDay) => onChange(value.map((item, i) => (i === index ? next : item)));
  const copyToOpenDays = (source: ScheduleDay) =>
    onChange(
      value.map((item) =>
        item.isOpen && item.day !== source.day ? withSessions(item, source.sessions.map((session) => ({ ...session }))) : item,
      ),
    );
  const openDays = value.filter((item) => item.isOpen).length;

  return (
    <div>
      <p className="mb-3 text-xs text-slate-500">
        {openDays === 0 ? "No visiting days selected." : `Open ${openDays} ${openDays === 1 ? "day" : "days"} a week.`}
      </p>
      <ul className="space-y-2">
        {value.map((item, index) => {
          const prefix = `schedule.${index}.`;
          const error = Object.entries(errors).find(([key]) => key === `schedule.${index}` || key.startsWith(prefix))?.[1];
          const patch = (position: number, change: Partial<ScheduleSession>) =>
            update(index, withSessions(item, item.sessions.map((session, i) => (i === position ? { ...session, ...change } : session))));

          return (
            <li
              key={item.day}
              className={cn(
                "rounded-lg border p-3 transition-colors sm:p-4",
                item.isOpen ? "border-slate-200 bg-white" : "border-slate-100 bg-slate-50",
              )}
            >
              <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-5">
                <div className="flex h-9 items-center justify-between gap-3 sm:w-40 sm:shrink-0 sm:justify-start">
                  <span className="flex items-center gap-3">
                    <Switch
                      checked={item.isOpen}
                      onChange={(next) => update(index, { ...item, isOpen: next })}
                      label={`${capitalize(item.day)} is a visiting day`}
                    />
                    <span className={cn("text-sm font-semibold", item.isOpen ? "text-slate-900" : "text-slate-400")}>
                      {capitalize(item.day)}
                    </span>
                  </span>
                  {item.isOpen ? null : <span className="text-xs text-slate-400 sm:hidden">Closed</span>}
                </div>

                {item.isOpen ? (
                  <div className="min-w-0 flex-1 space-y-2">
                    {item.sessions.map((session, position) => {
                      const fits = capacity(session, slotMinutes);
                      const over = fits !== null && session.limit > fits;

                      return (
                        <div key={position} className="rounded-md bg-slate-50 p-2.5">
                          <div className="flex flex-wrap items-center gap-2">
                            <span className="w-16 shrink-0 text-xs font-semibold uppercase tracking-wide text-slate-500">
                              Session {position + 1}
                            </span>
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
                            <label className="relative ml-auto flex items-center">
                              <span className="sr-only">Patient limit for this session</span>
                              <Users className="pointer-events-none absolute left-3 h-4 w-4 text-slate-400" />
                              <input
                                type="number"
                                min={1}
                                max={500}
                                required
                                value={Number.isFinite(session.limit) && session.limit > 0 ? session.limit : ""}
                                onChange={(event) => patch(position, { limit: event.target.valueAsNumber || 0 })}
                                placeholder="Limit"
                                className="h-10 w-28 rounded-md border border-slate-200 bg-white pl-9 pr-3 text-sm text-slate-900 outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                              />
                            </label>
                            {item.sessions.length > 1 ? (
                              <button
                                type="button"
                                onClick={() => update(index, withSessions(item, item.sessions.filter((_, i) => i !== position)))}
                                aria-label={`Remove session ${position + 1}`}
                                className="flex h-8 w-8 items-center justify-center rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                              >
                                <Trash2 className="h-4 w-4" />
                              </button>
                            ) : null}
                          </div>
                          {fits !== null ? (
                            <p className={cn("mt-1.5 pl-[4.5rem] text-xs", over ? "text-amber-600" : "text-slate-400")}>
                              {over
                                ? `Only about ${fits} patients fit at ${slotMinutes} min each.`
                                : `About ${fits} patients fit at ${slotMinutes} min each.`}
                            </p>
                          ) : null}
                        </div>
                      );
                    })}
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1 pt-0.5">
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
                      {openDays > 1 ? (
                        <button
                          type="button"
                          onClick={() => copyToOpenDays(item)}
                          className="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-800"
                        >
                          <Copy className="h-3.5 w-3.5" />
                          Copy to other open days
                        </button>
                      ) : null}
                    </div>
                  </div>
                ) : (
                  <span className="hidden h-9 items-center text-sm text-slate-400 sm:flex">Closed</span>
                )}
              </div>
              {error ? <p className="mt-2 text-xs text-rose-600">{error}</p> : null}
            </li>
          );
        })}
      </ul>
    </div>
  );
}
