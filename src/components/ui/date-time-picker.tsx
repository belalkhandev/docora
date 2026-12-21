import { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Calendar as CalendarIcon, Clock, ChevronLeft, ChevronRight, X } from 'lucide-react';

export type DateTimeMode = 'date' | 'datetime' | 'time' | 'daterange' | 'year' | 'month' | 'monthname' | 'weekday';

export interface RangeValue {
  start: string | null;
  end: string | null;
}

export interface RangePreset {
  label: string;
  range: () => RangeValue;
}

export interface DateTimePickerProps {
  mode?: DateTimeMode;
  value?: string | null;
  onChange?: (value: string | null) => void;
  range?: RangeValue;
  onRangeChange?: (range: RangeValue) => void;
  presets?: RangePreset[];
  interval?: number;
  showAge?: boolean;
  disablePast?: boolean;
  disableFuture?: boolean;
  minDate?: string;
  maxDate?: string;
  fromYear?: number;
  toYear?: number;
  placeholder?: string;
  invalid?: boolean;
  disabled?: boolean;
  className?: string;
  id?: string;
}

const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
const WEEKDAYS_FULL = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
const ITEM_H = 36;

const pad2 = (n: number) => String(n).padStart(2, '0');
const startOfDay = (d: Date) => new Date(d.getFullYear(), d.getMonth(), d.getDate());

function parseYmd(value?: string | null): Date | null {
  if (!value) return null;
  const m = value.slice(0, 10).match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (!m) return null;
  const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
  return Number.isNaN(d.getTime()) ? null : d;
}

const toYmd = (d: Date) => `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;

function parseTimeStr(value?: string | null): { h: number; m: number } {
  const m = (value ?? '').match(/(\d{1,2}):(\d{2})/);
  if (!m) return { h: 9, m: 0 };
  return { h: Math.min(23, Number(m[1])), m: Math.min(59, Number(m[2])) };
}

const fmtDate = (d: Date) => `${pad2(d.getDate())} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`;
function fmtTime(h: number, m: number) {
  const ampm = h >= 12 ? 'PM' : 'AM';
  return `${pad2(h % 12 || 12)}:${pad2(m)} ${ampm}`;
}

function computeAge(dob: Date): { y: number; m: number; d: number } {
  const now = new Date();
  let y = now.getFullYear() - dob.getFullYear();
  let m = now.getMonth() - dob.getMonth();
  let d = now.getDate() - dob.getDate();
  if (d < 0) { m -= 1; d += new Date(now.getFullYear(), now.getMonth(), 0).getDate(); }
  if (m < 0) { m += 12; y -= 1; }
  return { y, m, d };
}

interface DisabledOpts { minDate?: string; maxDate?: string; disablePast?: boolean; disableFuture?: boolean }

function isDateDisabled(date: Date, o: DisabledOpts): boolean {
  const t = startOfDay(date).getTime();
  const today = startOfDay(new Date()).getTime();
  if (o.disablePast && t < today) return true;
  if (o.disableFuture && t > today) return true;
  const min = parseYmd(o.minDate);
  const max = parseYmd(o.maxDate);
  if (min && t < startOfDay(min).getTime()) return true;
  if (max && t > startOfDay(max).getTime()) return true;
  return false;
}

function buildGrid(year: number, month: number): Date[] {
  const first = new Date(year, month, 1);
  const start = new Date(year, month, 1 - first.getDay());
  return Array.from({ length: 42 }, (_, i) => new Date(start.getFullYear(), start.getMonth(), start.getDate() + i));
}

function Wheel<T extends string | number>({ items, value, onChange, width = 'w-12', render, loop = false }: {
  items: T[]; value: T; onChange: (v: T) => void; width?: string; render?: (v: T) => string; loop?: boolean;
}) {
  const ref = useRef<HTMLDivElement>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const n = items.length;
  const idx = Math.max(0, items.findIndex((i) => i === value));
  const copies = loop && n > 1 ? Math.max(3, Math.round(120 / n)) : 1;
  const middle = Math.floor(copies / 2);
  const display = copies > 1 ? Array.from({ length: copies * n }, (_, k) => items[k % n]) : items;
  const centerJ = middle * n + idx;
  const centerRef = useRef(centerJ);
  centerRef.current = centerJ;

  useLayoutEffect(() => {
    if (ref.current) ref.current.scrollTop = centerRef.current * ITEM_H;
  }, [display.length]);

  const settle = () => {
    const el = ref.current;
    if (!el) return;
    const j = Math.round(el.scrollTop / ITEM_H);
    const ci = copies > 1 ? ((j % n) + n) % n : Math.min(n - 1, Math.max(0, j));
    if (items[ci] !== value) onChange(items[ci]);
    el.scrollTop = (middle * n + ci) * ITEM_H;
  };

  const handleScroll = () => {
    if (timer.current) clearTimeout(timer.current);
    timer.current = setTimeout(settle, 140);
  };

  const pick = (j: number) => {
    const ci = copies > 1 ? ((j % n) + n) % n : j;
    onChange(items[ci]);
    ref.current?.scrollTo({ top: (middle * n + ci) * ITEM_H, behavior: 'smooth' });
  };

  const move = (dir: -1 | 1) => {
    const cur = Math.max(0, items.findIndex((i) => i === value));
    let ni = cur + dir;
    if (loop) ni = ((ni % n) + n) % n;
    else ni = Math.min(n - 1, Math.max(0, ni));
    if (items[ni] !== value) onChange(items[ni]);
    ref.current?.scrollTo({ top: (middle * n + ni) * ITEM_H, behavior: 'smooth' });
  };

  return (
    <div
      ref={ref}
      tabIndex={0}
      role="listbox"
      aria-label="Use arrow keys or scroll to select"
      onScroll={handleScroll}
      onKeyDown={(e) => {
        if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
          e.preventDefault();
          move(e.key === 'ArrowUp' ? -1 : 1);
        }
      }}
      className={`h-[180px] ${width} snap-y snap-mandatory overflow-y-auto rounded-md outline-none focus-visible:ring-1 focus-visible:ring-brand-500/40 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden`}
    >
      <div className="py-[72px]">
        {display.map((it, j) => {
          const dist = Math.abs(j - centerJ);
          const cls = dist === 0 ? 'font-semibold text-slate-900' : dist === 1 ? 'text-slate-900/55' : 'text-slate-300';
          return (
            <button key={j} type="button" onClick={() => pick(j)} className={`flex h-9 w-full snap-center items-center justify-center text-sm tabular-nums transition-colors ${cls}`}>
              {render ? render(it) : it}
            </button>
          );
        })}
      </div>
    </div>
  );
}

export function DateTimePicker({
  mode = 'date', value, onChange, range, onRangeChange, presets, interval, showAge,
  disablePast, disableFuture, minDate, maxDate,
  fromYear = 1950, toYear = new Date().getFullYear() + 10,
  placeholder, invalid, disabled, className = '', id,
}: DateTimePickerProps) {
  const baseView: 'days' | 'months' | 'years' = mode === 'year' ? 'years' : mode === 'month' ? 'months' : 'days';
  const isCalendarMode = mode === 'date' || mode === 'datetime' || mode === 'daterange' || mode === 'month' || mode === 'year';

  const [open, setOpen] = useState(false);
  const [calView, setCalView] = useState<'days' | 'months' | 'years'>(baseView);
  const [hoverDate, setHoverDate] = useState<Date | null>(null);
  const [dual, setDual] = useState(false);
  const boxRef = useRef<HTMLDivElement>(null);
  const popupRef = useRef<HTMLDivElement>(null);
  const [pos, setPos] = useState<{ top: number; left: number } | null>(null);
  const disOpts: DisabledOpts = { minDate, maxDate, disablePast, disableFuture };

  const selectedDate = useMemo(() => parseYmd(value), [value]);
  const selTime = useMemo(() => parseTimeStr(value), [value]);
  const rangeStart = useMemo(() => parseYmd(range?.start), [range?.start]);
  const rangeEnd = useMemo(() => parseYmd(range?.end), [range?.end]);

  const selYear = mode === 'year' && value ? parseInt(value, 10) : null;
  const selMonthVal = mode === 'month' && value && /^\d{4}-\d{2}/.test(value) ? { y: +value.slice(0, 4), m: +value.slice(5, 7) - 1 } : null;
  const init = selectedDate ?? rangeStart
    ?? (selMonthVal ? new Date(selMonthVal.y, selMonthVal.m, 1)
      : selYear ? new Date(selYear, 0, 1)
      : new Date());
  const [view, setView] = useState({ y: init.getFullYear(), m: init.getMonth() });

  useEffect(() => {
    const onDoc = (e: MouseEvent) => {
      const t = e.target as Node;
      if (boxRef.current?.contains(t) || popupRef.current?.contains(t)) return;
      setOpen(false); setCalView(baseView); setHoverDate(null); setDual(false);
    };
    document.addEventListener('mousedown', onDoc);
    return () => document.removeEventListener('mousedown', onDoc);
  }, []);

  useEffect(() => {
    if (!open) return;
    const onEscape = (e: KeyboardEvent) => {
      if (e.key !== 'Escape') return;
      e.stopPropagation();
      setOpen(false);
    };
    document.addEventListener('keydown', onEscape, true);
    return () => document.removeEventListener('keydown', onEscape, true);
  }, [open]);

  useLayoutEffect(() => {
    if (!open) { setPos(null); return; }
    const compute = () => {
      const trigger = boxRef.current?.getBoundingClientRect();
      if (!trigger) return;
      const pw = popupRef.current?.offsetWidth ?? 300;
      const ph = popupRef.current?.offsetHeight ?? 340;
      const margin = 8;
      let left = trigger.left;
      if (left + pw > window.innerWidth - margin) left = Math.max(margin, window.innerWidth - margin - pw);
      let top = trigger.bottom + 4;
      if (top + ph > window.innerHeight - margin && trigger.top - ph - 4 > margin) top = trigger.top - ph - 4;
      setPos({ top, left });
    };
    compute();
    const raf = requestAnimationFrame(compute);
    window.addEventListener('scroll', compute, true);
    window.addEventListener('resize', compute);
    return () => {
      cancelAnimationFrame(raf);
      window.removeEventListener('scroll', compute, true);
      window.removeEventListener('resize', compute);
    };
  }, [open]);

  const display = (() => {
    if (mode === 'time') return value ? fmtTime(selTime.h, selTime.m) : '';
    if (mode === 'year') return value ?? '';
    if (mode === 'month') return selMonthVal ? `${MONTHS_SHORT[selMonthVal.m]} ${selMonthVal.y}` : '';
    if (mode === 'weekday') return value !== null && value !== undefined && value !== '' ? WEEKDAYS_FULL[+value] : '';
    if (mode === 'monthname') return value !== null && value !== undefined && value !== '' ? MONTHS[+value] : '';
    if (mode === 'daterange') {
      if (!rangeStart && !rangeEnd) return '';
      return `${rangeStart ? fmtDate(rangeStart) : '…'} – ${rangeEnd ? fmtDate(rangeEnd) : '…'}`;
    }
    if (!selectedDate) return '';
    return mode === 'datetime' ? `${fmtDate(selectedDate)}, ${fmtTime(selTime.h, selTime.m)}` : fmtDate(selectedDate);
  })();

  const ph = placeholder ?? (mode === 'time' ? 'Pick a time' : mode === 'daterange' ? 'Pick a date range' : mode === 'datetime' ? 'Pick date & time' : mode === 'year' ? 'Pick a year' : mode === 'month' ? 'Pick a month' : mode === 'monthname' ? 'Pick a month' : mode === 'weekday' ? 'Pick a day' : 'Pick a date');

  const emitDate = (d: Date) => {
    if (mode === 'datetime') onChange?.(`${toYmd(d)} ${pad2(selTime.h)}:${pad2(selTime.m)}`);
    else onChange?.(toYmd(d));
  };
  const setTime = (h: number, m: number) => {
    if (mode === 'time') onChange?.(`${pad2(h)}:${pad2(m)}`);
    else onChange?.(`${selectedDate ? toYmd(selectedDate) : toYmd(new Date())} ${pad2(h)}:${pad2(m)}`);
  };

  const handleDayClick = (d: Date) => {
    if (isDateDisabled(d, disOpts)) return;
    if (mode === 'daterange') {
      if (!rangeStart || (rangeStart && rangeEnd)) onRangeChange?.({ start: toYmd(d), end: null });
      else if (d < rangeStart) { onRangeChange?.({ start: toYmd(d), end: toYmd(rangeStart) }); setOpen(false); }
      else { onRangeChange?.({ start: toYmd(rangeStart), end: toYmd(d) }); setOpen(false); }
      return;
    }
    emitDate(d);
    if (mode === 'date') setOpen(false);
  };

  const prevM = (v: { y: number; m: number }) => ({ y: v.m === 0 ? v.y - 1 : v.y, m: v.m === 0 ? 11 : v.m - 1 });
  const nextM = (v: { y: number; m: number }) => ({ y: v.m === 11 ? v.y + 1 : v.y, m: v.m === 11 ? 0 : v.m + 1 });
  const goPrev = () => {
    if (calView === 'months') return setView((v) => ({ ...v, y: v.y - 1 }));
    if (calView === 'years') return setView((v) => ({ ...v, y: v.y - 12 }));
    if (mode === 'daterange' && !dual) setDual(true);
    setView(prevM);
  };
  const goNext = () => {
    if (calView === 'months') return setView((v) => ({ ...v, y: v.y + 1 }));
    if (calView === 'years') return setView((v) => ({ ...v, y: v.y + 12 }));
    if (mode === 'daterange' && !dual) return setDual(true);
    setView(nextM);
  };

  const todayYmd = toYmd(new Date());
  const yearWindowStart = view.y - 5;

  const inRange = (d: Date) => {
    if (mode !== 'daterange' || !rangeStart || !rangeEnd) return false;
    const t = startOfDay(d).getTime();
    return t > startOfDay(rangeStart).getTime() && t < startOfDay(rangeEnd).getTime();
  };
  const isSelected = (d: Date) => {
    const ymd = toYmd(d);
    if (mode === 'daterange') return ymd === range?.start || ymd === range?.end;
    return selectedDate != null && ymd === toYmd(selectedDate);
  };

  const previewing = mode === 'daterange' && !!rangeStart && !rangeEnd && !!hoverDate;
  const inPreview = (d: Date) => {
    if (!previewing || !rangeStart || !hoverDate) return false;
    const t = startOfDay(d).getTime();
    const a = startOfDay(rangeStart).getTime();
    const b = startOfDay(hoverDate).getTime();
    return t > Math.min(a, b) && t < Math.max(a, b);
  };
  const isPreviewEnd = (d: Date) => previewing && !!hoverDate && toYmd(d) === toYmd(hoverDate) && toYmd(d) !== range?.start;

  const nextMonth = { y: view.m === 11 ? view.y + 1 : view.y, m: view.m === 11 ? 0 : view.m + 1 };
  const renderDayGrid = (py: number, pm: number) => (
    <div className="grid grid-cols-7 gap-0.5" onMouseLeave={() => hoverDate && setHoverDate(null)}>
      {WEEKDAYS.map((w) => <div key={w} className="flex h-7 items-center justify-center text-[10px] font-semibold uppercase text-slate-500">{w}</div>)}
      {buildGrid(py, pm).map((d) => {
        const outside = d.getMonth() !== pm;
        const dis = isDateDisabled(d, disOpts);
        const sel = isSelected(d);
        const between = inRange(d) || inPreview(d);
        const previewEnd = isPreviewEnd(d);
        const isToday = toYmd(d) === todayYmd;
        return (
          <button
            key={d.toISOString()}
            type="button"
            disabled={dis}
            onClick={() => handleDayClick(d)}
            onMouseEnter={mode === 'daterange' && !dis ? () => setHoverDate(d) : undefined}
            className={`flex h-8 items-center justify-center rounded-md text-sm transition-colors ${
              sel ? 'bg-brand-600 font-semibold text-white'
                : previewEnd ? 'bg-brand-500 font-semibold text-white'
                : between ? 'bg-brand-50 text-brand-700'
                : dis ? 'cursor-not-allowed text-slate-300'
                : outside ? 'text-slate-300 hover:bg-slate-100'
                : 'text-slate-900 hover:bg-slate-100'
            } ${isToday && !sel && !previewEnd ? 'ring-1 ring-inset ring-brand-500/40' : ''}`}
          >
            {d.getDate()}
          </button>
        );
      })}
    </div>
  );

  const h12 = selTime.h % 12 || 12;
  const period: 'AM' | 'PM' = selTime.h >= 12 ? 'PM' : 'AM';
  const minutes = useMemo(() => {
    if (interval && interval > 1) return Array.from({ length: Math.ceil(60 / interval) }, (_, i) => i * interval).filter((x) => x < 60);
    return Array.from({ length: 60 }, (_, i) => i);
  }, [interval]);
  const displayMin = minutes.includes(selTime.m) ? selTime.m : minutes.reduce((p, c) => (Math.abs(c - selTime.m) < Math.abs(p - selTime.m) ? c : p), minutes[0]);
  const to24 = (hh12: number, p: 'AM' | 'PM') => (p === 'PM' ? (hh12 % 12) + 12 : hh12 % 12);

  const borderState = invalid ? 'border-rose-400 focus:border-rose-400 focus:ring-rose-200' : 'border-slate-200 focus:border-brand-500 focus:ring-brand-500/20';

  const monthLabelBtn = 'rounded px-1.5 py-0.5 text-sm font-semibold text-slate-900 transition-colors hover:bg-slate-100';

  return (
    <div ref={boxRef} className={`relative ${className}`}>
      <button
        type="button"
        id={id}
        disabled={disabled}
        onClick={() => { const next = !open; setOpen(next); setCalView(baseView); setHoverDate(null); if (next) setDual(false); }}
        className={`inline-flex h-10 w-full items-center gap-2 rounded-md border bg-white px-3 text-left text-sm outline-none transition-colors focus:ring-2 disabled:cursor-not-allowed disabled:opacity-50 ${borderState}`}
      >
        <span className={`flex-1 truncate ${display ? 'text-slate-900' : 'text-slate-400'}`}>{display || ph}</span>
        {display && !disabled && (
          <span
            role="button"
            tabIndex={-1}
            onClick={(e) => { e.stopPropagation(); if (mode === 'daterange') onRangeChange?.({ start: null, end: null }); else onChange?.(null); }}
            className="shrink-0 text-slate-500 transition-colors hover:text-rose-500"
            aria-label="Clear"
          >
            <X size={14} />
          </span>
        )}
        {mode === 'time' ? <Clock size={15} className="shrink-0 text-slate-500" /> : <CalendarIcon size={15} className="shrink-0 text-slate-500" />}
      </button>

      {showAge && mode === 'date' && selectedDate && (
        <p className="mt-1 text-xs text-slate-500">Age: {(() => { const a = computeAge(selectedDate); return `${a.y}y ${a.m}m ${a.d}d`; })()}</p>
      )}

      {open && createPortal(
        <div
          ref={popupRef}
          style={{ position: 'fixed', top: pos?.top ?? -9999, left: pos?.left ?? -9999, visibility: pos ? 'visible' : 'hidden' }}
          className="z-[80] w-max rounded-md border border-slate-200 bg-white p-3 shadow-lg"
        >
          <div className="flex items-start gap-3">
            {isCalendarMode && (mode === 'daterange' && calView === 'days' && dual ? (
              <div className="flex items-start gap-4">
                <div className="w-[252px]">
                  <div className="mb-2 flex items-center justify-between">
                    <button type="button" onClick={goPrev} className="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"><ChevronLeft size={16} /></button>
                    <div className="flex items-center gap-0.5">
                      <button type="button" className={monthLabelBtn} onClick={() => setCalView('months')}>{MONTHS[view.m]}</button>
                      <button type="button" className={monthLabelBtn} onClick={() => setCalView('years')}>{view.y}</button>
                    </div>
                    <span className="w-6" />
                  </div>
                  {renderDayGrid(view.y, view.m)}
                </div>
                <div className="w-[252px]">
                  <div className="mb-2 flex items-center justify-between">
                    <span className="w-6" />
                    <div className="flex items-center gap-0.5">
                      <button type="button" className={monthLabelBtn} onClick={() => { setView(nextMonth); setCalView('months'); }}>{MONTHS[nextMonth.m]}</button>
                      <button type="button" className={monthLabelBtn} onClick={() => { setView(nextMonth); setCalView('years'); }}>{nextMonth.y}</button>
                    </div>
                    <button type="button" onClick={goNext} className="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"><ChevronRight size={16} /></button>
                  </div>
                  {renderDayGrid(nextMonth.y, nextMonth.m)}
                </div>
              </div>
            ) : (
              <div className="w-[252px]">
                <div className="mb-2 flex items-center justify-between">
                  <button type="button" onClick={goPrev} className="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"><ChevronLeft size={16} /></button>
                  <div className="flex items-center gap-0.5">
                    {calView === 'days' && (
                      <>
                        <button type="button" className={monthLabelBtn} onClick={() => setCalView('months')}>{MONTHS[view.m]}</button>
                        <button type="button" className={monthLabelBtn} onClick={() => setCalView('years')}>{view.y}</button>
                      </>
                    )}
                    {calView === 'months' && <button type="button" className={monthLabelBtn} onClick={() => setCalView('years')}>{view.y}</button>}
                    {calView === 'years' && <span className="px-1.5 text-sm font-semibold text-slate-900">{yearWindowStart} – {yearWindowStart + 11}</span>}
                  </div>
                  <button type="button" onClick={goNext} className="rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900"><ChevronRight size={16} /></button>
                </div>

                {calView === 'days' && renderDayGrid(view.y, view.m)}

                {calView === 'months' && (
                  <div className="grid grid-cols-3 gap-1.5 py-2">
                    {MONTHS_SHORT.map((mo, i) => (
                      <button
                        key={mo}
                        type="button"
                        onClick={() => { if (mode === 'month') { onChange?.(`${view.y}-${pad2(i + 1)}`); setOpen(false); } else { setView((v) => ({ ...v, m: i })); setCalView('days'); } }}
                        className={`flex h-10 items-center justify-center rounded-md text-sm transition-colors ${(mode === 'month' ? selMonthVal?.y === view.y && selMonthVal?.m === i : i === view.m) ? 'bg-brand-600 font-semibold text-white' : 'text-slate-900 hover:bg-slate-100'}`}
                      >
                        {mo}
                      </button>
                    ))}
                  </div>
                )}

                {calView === 'years' && (
                  <div className="grid grid-cols-3 gap-1.5 py-2">
                    {Array.from({ length: 12 }, (_, i) => yearWindowStart + i).map((y) => {
                      const dis = y < fromYear || y > toYear;
                      return (
                        <button
                          key={y}
                          type="button"
                          disabled={dis}
                          onClick={() => { if (mode === 'year') { onChange?.(String(y)); setOpen(false); } else { setView((v) => ({ ...v, y })); setCalView(mode === 'month' ? 'months' : 'days'); } }}
                          className={`flex h-10 items-center justify-center rounded-md text-sm transition-colors ${(mode === 'year' ? selYear === y : y === view.y) ? 'bg-brand-600 font-semibold text-white' : dis ? 'cursor-not-allowed text-slate-300' : 'text-slate-900 hover:bg-slate-100'}`}
                        >
                          {y}
                        </button>
                      );
                    })}
                  </div>
                )}
              </div>
            ))}

            {mode === 'daterange' && presets && presets.length > 0 && !dual && (
              <div className="flex w-[150px] shrink-0 flex-col gap-0.5 self-stretch border-l border-slate-200 pl-3">
                {presets.map((p) => (
                  <button key={p.label} type="button" onClick={() => { onRangeChange?.(p.range()); setOpen(false); }} className="rounded-md px-2.5 py-1.5 text-left text-sm text-slate-900 transition-colors hover:bg-slate-100">{p.label}</button>
                ))}
              </div>
            )}

            {(mode === 'time' || mode === 'datetime') && (
              <div className="relative px-1 py-1">
                <div className="pointer-events-none absolute inset-x-1 top-1/2 h-9 -translate-y-1/2 rounded-md bg-brand-50" />
                <div className="relative flex items-center justify-center">
                  <Wheel items={Array.from({ length: 12 }, (_, i) => i + 1)} value={h12} onChange={(v) => setTime(to24(v, period), displayMin)} render={(v) => pad2(v)} loop />
                  <span className="px-0.5 text-sm font-semibold text-slate-900">:</span>
                  <Wheel items={minutes} value={displayMin} onChange={(v) => setTime(to24(h12, period), v)} render={(v) => pad2(v)} loop />
                  <Wheel items={['AM', 'PM'] as const} value={period} width="w-12" onChange={(v) => setTime(to24(h12, v), displayMin)} />
                </div>
              </div>
            )}

            {mode === 'weekday' && (
              <div className="w-[180px]">
                {WEEKDAYS_FULL.map((w, i) => (
                  <button key={w} type="button" onClick={() => { onChange?.(String(i)); setOpen(false); }} className={`flex h-9 w-full items-center rounded-md px-3 text-sm transition-colors ${String(i) === value ? 'bg-brand-600 font-semibold text-white' : 'text-slate-900 hover:bg-slate-100'}`}>{w}</button>
                ))}
              </div>
            )}

            {mode === 'monthname' && (
              <div className="grid w-[240px] grid-cols-3 gap-1.5">
                {MONTHS_SHORT.map((mo, i) => (
                  <button key={mo} type="button" onClick={() => { onChange?.(String(i)); setOpen(false); }} className={`flex h-10 items-center justify-center rounded-md text-sm transition-colors ${String(i) === value ? 'bg-brand-600 font-semibold text-white' : 'text-slate-900 hover:bg-slate-100'}`}>{mo}</button>
                ))}
              </div>
            )}
          </div>
        </div>,
        document.body,
      )}
    </div>
  );
}
