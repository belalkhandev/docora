"use client";

import {
  Children,
  useCallback,
  useEffect,
  useLayoutEffect,
  useRef,
  useState,
  type CSSProperties,
  type ReactNode,
  type RefObject,
} from "react";
import { createPortal } from "react-dom";
import { Circle, Grip, Plus, Trash2, X } from "lucide-react";
import { searchRxTerms, type RxTermType } from "@/actions/prescriptions";
import { cn } from "@/lib/utils";
import { bestMatchFirst, searchIn } from "@/lib/search";

export const BRAND = "#136AFB";

export const fieldClass =
  "h-9 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-sm placeholder:text-slate-400 focus:border-[#136AFB] focus:outline-none focus:ring-1 focus:ring-inset focus:ring-[#136AFB] disabled:bg-slate-50 disabled:text-slate-400";

export const unitClass = fieldClass.replace("w-full", "w-[4.75rem] shrink-0").replace("px-3", "px-2");

export function useOutside(ref: RefObject<HTMLElement | null>, onOutside: () => void, active = true) {
  useEffect(() => {
    if (!active) return;

    const handler = (event: MouseEvent) => {
      const target = event.target;
      if (target instanceof Element && target.closest("[data-rx-portal], [data-rx-keep-open]")) return;
      if (ref.current && target instanceof Node && !ref.current.contains(target)) onOutside();
    };
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") onOutside();
    };
    document.addEventListener("mousedown", handler);
    document.addEventListener("keydown", onKey);

    return () => {
      document.removeEventListener("mousedown", handler);
      document.removeEventListener("keydown", onKey);
    };
  }, [ref, onOutside, active]);
}

export function useRows<T>(items: T[], onChange: (items: T[]) => void) {
  const update = (index: number, patch: Partial<T>) =>
    onChange(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));
  const remove = (index: number) => onChange(items.filter((_, i) => i !== index));

  return { update, remove };
}

export function useDropdownPosition(
  anchor: RefObject<HTMLElement | null>,
  open: boolean,
  maxHeight = 224,
  minWidth = 192,
) {
  const [style, setStyle] = useState<CSSProperties>({ position: "fixed", left: -9999, top: -9999 });

  useLayoutEffect(() => {
    if (!open) return;

    let last = "";
    const place = () => {
      const element = anchor.current;
      if (!element) return;

      const rect = element.getBoundingClientRect();
      const room = { below: window.innerHeight - rect.bottom - 8, above: rect.top - 8 };
      const flip = room.below < Math.min(maxHeight, 160) && room.above > room.below;
      const available = Math.max(120, Math.min(maxHeight, flip ? room.above : room.below));
      const next: CSSProperties = {
        position: "fixed",
        left: Math.max(8, Math.min(rect.left, window.innerWidth - Math.max(rect.width, minWidth) - 8)),
        width: Math.max(rect.width, minWidth),
        maxHeight: available,
        ...(flip ? { bottom: window.innerHeight - rect.top + 4 } : { top: rect.bottom + 4 }),
      };

      const key = JSON.stringify(next);
      if (key === last) return;
      last = key;
      setStyle(next);
    };

    // The anchor can move without resizing (e.g. the draft row drops down when an
    // item is added), so keep following it while the menu is open.
    let frame = 0;
    const follow = () => {
      place();
      frame = window.requestAnimationFrame(follow);
    };
    follow();

    return () => window.cancelAnimationFrame(frame);
  }, [anchor, open, maxHeight, minWidth]);

  return style;
}

export interface PanelOffset {
  x?: number;
  y?: number;
  align?: "left" | "right" | "beside";
}

const PANEL_MARGIN = 12;
const BAR_CLEARANCE = 68;
const MIN_PANEL_HEIGHT = 200;

export function useAnchoredPanel(offset: PanelOffset = {}) {
  const ref = useRef<HTMLDivElement>(null);
  const [style, setStyle] = useState<CSSProperties>({ position: "fixed", left: -9999, top: -9999 });
  const { x = 0, y = 0, align = "left" } = offset;

  const place = useCallback(() => {
    const element = ref.current;
    const anchor = element?.parentElement;
    if (!element || !anchor) return;

    const rect = anchor.getBoundingClientRect();
    const width = element.offsetWidth;
    const height = element.offsetHeight;

    let left = align === "right" ? rect.right - width + x : rect.left + x;
    let top = rect.top + y;
    let maxHeight: number | undefined;

    if (align === "beside") {
      const room = {
        right: window.innerWidth - rect.right - PANEL_MARGIN - x,
        left: rect.left - PANEL_MARGIN - x,
        below: window.innerHeight - rect.bottom - BAR_CLEARANCE - x,
        above: rect.top - PANEL_MARGIN - x,
      };
      if (room.right >= width) left = rect.right + x;
      else if (room.left >= width) left = rect.left - width - x;
      else if (Math.max(room.below, room.above) >= MIN_PANEL_HEIGHT) {
        const below = room.below >= room.above;
        maxHeight = below ? room.below : room.above;
        top = below ? rect.bottom + x : rect.top - Math.min(height, maxHeight) - x;
      } else left = room.right >= room.left ? rect.right + x : rect.left - width - x;
    }

    left = Math.min(Math.max(PANEL_MARGIN, left), Math.max(PANEL_MARGIN, window.innerWidth - width - PANEL_MARGIN));
    top = Math.min(Math.max(PANEL_MARGIN, top), Math.max(PANEL_MARGIN, window.innerHeight - height - BAR_CLEARANCE));

    setStyle({ position: "fixed", left, top, maxHeight });
  }, [x, y, align]);

  useLayoutEffect(() => {
    place();
    window.addEventListener("resize", place);
    window.addEventListener("scroll", place, true);

    return () => {
      window.removeEventListener("resize", place);
      window.removeEventListener("scroll", place, true);
    };
  }, [place]);

  return { ref, style, reposition: place };
}

export interface FocusRequest {
  section: string;
  area?: string;
  index: number;
  tab?: string;
  nonce: number;
}

const FOCUSABLE = "input:not([disabled]):not([type=hidden]), textarea:not([disabled]), select:not([disabled])";

export function useFocusRequest(root: RefObject<HTMLElement | null>, request?: FocusRequest | null) {
  const nonce = request?.nonce;

  useEffect(() => {
    if (!request) return;

    let inner = 0;
    const outer = window.requestAnimationFrame(() => {
      inner = window.requestAnimationFrame(() => {
        const scope = root.current;
        if (!scope) return;

        const area = request.area ? scope.querySelector<HTMLElement>(`[data-area="${request.area}"]`) : null;
        const row = area?.children[request.index] as HTMLElement | undefined;
        const target = (row ?? area ?? scope).querySelector<HTMLElement>(FOCUSABLE);

        row?.scrollIntoView({ block: "nearest" });
        target?.focus({ preventScroll: true });
        if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement) target.select();
      });
    });

    return () => {
      window.cancelAnimationFrame(outer);
      window.cancelAnimationFrame(inner);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [nonce]);
}

interface FloatingPanelProps {
  focus?: FocusRequest | null;
  title: string;
  onClose: () => void;
  children: ReactNode;
  headerExtra?: ReactNode;
  offset?: PanelOffset;
}

export function FloatingPanel({ title, onClose, children, headerExtra, offset, focus }: FloatingPanelProps) {
  const { ref, style } = useAnchoredPanel(offset);
  useOutside(ref, onClose);
  useFocusRequest(ref, focus);

  return (
    <div
      ref={ref}
      role="dialog"
      aria-label={title}
      style={style}
      className="z-40 flex max-h-[calc(100vh-1.5rem)] w-[890px] max-w-[calc(100vw-1.5rem)] flex-col overflow-hidden rounded-md border border-slate-200 bg-white shadow-[0_12px_32px_rgba(15,23,42,0.14)] print:hidden"
    >
      <div className="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
        <div className="min-w-0 flex-1">
          <h2 className="text-xs font-semibold uppercase tracking-[0.08em] text-slate-500">{title}</h2>
          {headerExtra ? <div className="mt-2">{headerExtra}</div> : null}
        </div>
        <button
          type="button"
          onClick={onClose}
          className="-mr-1 shrink-0 rounded p-0.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700"
          title="Close"
          aria-label="Close"
        >
          <X className="h-[15px] w-[15px]" />
        </button>
      </div>
      <div className="thin-scrollbar min-h-0 flex-1 overflow-y-auto px-4 py-3">{children}</div>
    </div>
  );
}

export function PanelTabs<K extends string>({
  tabs,
  active,
  onChange,
  label,
}: {
  tabs: { key: K; label: string }[];
  active: K;
  onChange: (key: K) => void;
  label: string;
}) {
  return (
    <div role="tablist" aria-label={label} className="mb-4 flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1">
      {tabs.map((item) => (
        <button
          key={item.key}
          type="button"
          role="tab"
          aria-selected={item.key === active}
          onClick={() => onChange(item.key)}
          className={cn(
            "whitespace-nowrap rounded-md px-3 py-1.5 text-sm font-medium transition-colors",
            item.key === active
              ? "bg-white text-[#136AFB] shadow-sm ring-1 ring-slate-200"
              : "text-slate-600 hover:bg-white/60 hover:text-slate-900",
          )}
        >
          {item.label}
        </button>
      ))}
    </div>
  );
}

export function RowsArea({ children, height = "h-[188px]", area }: { children: ReactNode; height?: string; area?: string }) {
  const ref = useRef<HTMLDivElement>(null);
  const count = Children.count(children);

  useEffect(() => {
    const element = ref.current;
    if (element) element.scrollTop = element.scrollHeight;
  }, [count]);

  return (
    <div
      ref={ref}
      data-area={area}
      className={cn(
        height,
        "thin-scrollbar space-y-1.5 overflow-y-auto rounded-md border border-slate-200 bg-white px-2.5 pb-2 pt-2.5",
      )}
    >
      {children}
    </div>
  );
}

export function RowMarker({ draft = false }: { draft?: boolean }) {
  return (
    <span className="mt-2 flex h-5 w-4 shrink-0 items-center justify-center text-slate-300" aria-hidden>
      {draft ? <Plus className="h-[13px] w-[13px]" strokeWidth={2} /> : <Circle className="h-[7px] w-[7px] fill-slate-300" />}
    </span>
  );
}

export function DeleteButton({
  onClick,
  disabled = false,
  label = "Remove",
}: {
  onClick: () => void;
  disabled?: boolean;
  label?: string;
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      disabled={disabled}
      aria-label={label}
      className="mt-2 rounded p-1 text-red-500 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-30"
    >
      <Trash2 className="h-[18px] w-[18px]" />
    </button>
  );
}

interface SuggestInputProps {
  id?: string;
  value: string;
  onChange: (value: string) => void;
  onCommit?: (value: string) => void;
  options?: string[];
  placeholder?: string;
  autoFocus?: boolean;
  ariaLabel?: string;
  className?: string;
  filter?: boolean;
  describe?: (option: string) => string | undefined;
  remoteType?: RxTermType;
  header?: (control: { value: string; set: (value: string) => void; done: () => void }) => ReactNode;
}

export function SuggestInput({
  id,
  value,
  onChange,
  onCommit,
  options = [],
  placeholder,
  autoFocus,
  ariaLabel,
  className,
  filter = true,
  describe,
  remoteType,
  header,
}: SuggestInputProps) {
  const [open, setOpen] = useState(!!autoFocus);
  const [keypad, setKeypad] = useState(false);
  const keypadOpen = useRef(false);
  keypadOpen.current = keypad;
  const [highlight, setHighlight] = useState(0);
  const box = useRef<HTMLDivElement>(null);
  const menuStyle = useDropdownPosition(box, open, keypad ? 400 : 224, keypad ? 248 : 192);
  useOutside(
    box,
    () => {
      setOpen(false);
      setKeypad(false);
    },
    open,
  );

  const committed = useRef(false);
  const previous = useRef(value);
  useEffect(() => {
    if (committed.current || (previous.current && !value)) {
      committed.current = false;
      if (!keypadOpen.current) {
        setOpen(!!autoFocus);
        setKeypad(false);
      }
      setHighlight(0);
    }
    previous.current = value;
  }, [value, autoFocus]);

  const term = (value ?? "").trim().toLowerCase();
  const [remote, setRemote] = useState<string[]>([]);

  useEffect(() => {
    if (!remoteType || !open || term.length < 2) {
      setRemote([]);
      return;
    }

    let cancelled = false;
    const timer = setTimeout(() => {
      searchRxTerms(remoteType, term).then((found) => {
        if (!cancelled) setRemote(found);
      });
    }, 200);

    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [remoteType, open, term]);

  const local = filter ? searchIn(options, term, (option) => [option]) : options;
  const all = [...local, ...remote.filter((option) => !local.includes(option))];
  const shown = (filter ? bestMatchFirst(all, term, (option) => [option]) : all).slice(0, 30);

  function choose(option: string) {
    committed.current = true;
    onChange(option);
    onCommit?.(option);
    setOpen(!!autoFocus);
    setHighlight(0);
  }

  return (
    <div ref={box} className={cn("relative w-full", className)}>
      <input
        id={id}
        autoFocus={autoFocus}
        value={value}
        placeholder={placeholder}
        aria-label={ariaLabel ?? placeholder}
        onFocus={() => setOpen(true)}
        onClick={() => {
          setOpen(true);
          setKeypad(false);
        }}
        onBlur={() => setOpen(false)}
        onChange={(event) => {
          committed.current = false;
          onChange(event.target.value);
          setOpen(true);
          setHighlight(0);
        }}
        onKeyDown={(event) => {
          if (event.key === "ArrowDown") {
            event.preventDefault();
            setOpen(true);
            setHighlight((current) => Math.min(current + 1, shown.length - 1));
          } else if (event.key === "ArrowUp") {
            event.preventDefault();
            setHighlight((current) => Math.max(current - 1, 0));
          } else if (event.key === "Enter") {
            event.preventDefault();
            if (open && shown[highlight] && value.trim() !== shown[highlight]) choose(shown[highlight]);
            else if (value.trim()) {
              committed.current = true;
              onCommit?.(value.trim());
              setOpen(!!autoFocus);
              setHighlight(0);
            }
          }
        }}
        className={fieldClass}
        style={header ? { paddingRight: 38 } : undefined}
      />
      {header ? (
        <button
          type="button"
          aria-label={keypad ? "Hide keypad" : "Show keypad"}
          aria-pressed={keypad}
          title="Keypad"
          onMouseDown={(event) => event.preventDefault()}
          onClick={() => {
            setKeypad((current) => !current);
            setOpen(true);
          }}
          className={cn(
            "absolute right-1.5 top-1/2 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-[#136AFB]",
            keypad && "bg-blue-50 text-[#136AFB]",
          )}
        >
          <Grip className="h-4 w-4" />
        </button>
      ) : null}
      {open && (keypad ? header : shown.length > 0)
        ? createPortal(
            <div
              data-rx-portal
              style={menuStyle}
              onMouseDown={(event) => event.preventDefault()}
              className="thin-scrollbar z-[60] overflow-y-auto rounded-md bg-white py-1 shadow-lg ring-1 ring-slate-200 print:hidden"
            >
              {keypad && header
                ? header({
                value,
                set: (next) => {
                  committed.current = false;
                  onChange(next);
                  setHighlight(0);
                },
                done: () => {
                  committed.current = true;
                  onCommit?.(value.trim());
                  setOpen(!!autoFocus);
                  setKeypad(false);
                  setHighlight(0);
                },
              })
                : null}
              {keypad ? null : shown.map((option, index) => (
                <button
                  key={option}
                  type="button"
                  onMouseDown={(event) => event.preventDefault()}
                  onClick={() => choose(option)}
                  className={cn(
                    "block w-full px-4 py-2 text-left text-sm text-slate-900",
                    index === highlight ? "bg-slate-100" : "hover:bg-slate-50",
                  )}
                >
                  {option}
                  {describe?.(option) ? (
                    <span className="ml-2 text-xs text-slate-400">{describe(option)}</span>
                  ) : null}
                </button>
              ))}
            </div>,
            document.body,
          )
        : null}
    </div>
  );
}

interface PresetPanelsProps {
  suggestions: string[];
  selected: string[];
  onPick: (value: string) => void;
  renderChip?: (value: string) => ReactNode;
  chipVariant?: "plain" | "medicine";
}

export function PresetPanels({
  suggestions,
  selected,
  onPick,
  renderChip,
  chipVariant = "plain",
}: PresetPanelsProps) {
  return (
    <div className="mt-3 rounded-md border border-slate-200 bg-white p-2">
      <div className="thin-scrollbar flex max-h-[140px] min-h-[80px] flex-wrap content-start gap-2 overflow-y-auto">
        {suggestions.map((item) => {
          const isSelected = selected.includes(item);

          return (
            <button
              key={item}
              type="button"
              onClick={() => onPick(item)}
              className={cn(
                "rounded-full border px-3 py-1 text-xs",
                chipVariant === "medicine" && "inline-flex items-center",
                isSelected
                  ? "border-[#136AFB] text-[#136AFB]"
                  : chipVariant === "medicine"
                    ? "border-slate-200 bg-white text-slate-500 hover:border-slate-300 hover:text-slate-800"
                    : "border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900",
              )}
            >
              {renderChip ? renderChip(item) : item}
            </button>
          );
        })}
      </div>
    </div>
  );
}
