"use client";

import {
  Children,
  isValidElement,
  useEffect,
  useId,
  useMemo,
  useRef,
  useState,
  type ChangeEvent,
  type CSSProperties,
  type KeyboardEvent,
  type ReactElement,
  type ReactNode,
  type SelectHTMLAttributes,
} from "react";
import { Check, ChevronDown, Search } from "lucide-react";
import { cn } from "@/lib/utils";

interface Option {
  value: string;
  label: string;
  disabled: boolean;
}

interface SelectProps extends Omit<SelectHTMLAttributes<HTMLSelectElement>, "children" | "size"> {
  children?: ReactNode;
  /** Show a search box inside the list. Turns on by itself for long lists. */
  searchable?: boolean;
  /** Skip the default field styling; `className` then fully styles the trigger. */
  bare?: boolean;
  searchPlaceholder?: string;
}

const controlStyles = [
  "w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900",
  "focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20",
  "disabled:bg-slate-50 disabled:text-slate-400 aria-invalid:border-rose-400",
].join(" ");

const AUTO_SEARCH_FROM = 9;

function textOf(node: ReactNode): string {
  if (node === null || node === undefined || typeof node === "boolean") return "";
  if (typeof node === "string" || typeof node === "number") return String(node);
  if (Array.isArray(node)) return node.map(textOf).join("");
  if (isValidElement(node)) return textOf((node.props as { children?: ReactNode }).children);
  return "";
}

function collect(children: ReactNode, into: Option[] = []): Option[] {
  Children.forEach(children, (child) => {
    if (!isValidElement(child)) return;
    const element = child as ReactElement<{ value?: string | number; disabled?: boolean; children?: ReactNode }>;

    if (element.type === "option") {
      const label = textOf(element.props.children);
      into.push({
        value: element.props.value !== undefined ? String(element.props.value) : label,
        label,
        disabled: Boolean(element.props.disabled),
      });
    } else if (element.props.children) {
      collect(element.props.children, into);
    }
  });

  return into;
}

export function Select({
  children,
  className,
  value,
  defaultValue,
  onChange,
  name,
  id,
  disabled,
  searchable,
  bare = false,
  searchPlaceholder = "Search…",
  "aria-label": ariaLabel,
  "aria-invalid": ariaInvalid,
}: SelectProps) {
  const options = useMemo(() => collect(children), [children]);
  const [inner, setInner] = useState(String(defaultValue ?? ""));
  const current = value !== undefined ? String(value) : inner;
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");
  const [active, setActive] = useState(0);
  const [panel, setPanel] = useState<CSSProperties>({});
  const root = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const list = useRef<HTMLUListElement>(null);
  const search = useRef<HTMLInputElement>(null);
  const listId = useId();

  const withSearch = searchable ?? options.length >= AUTO_SEARCH_FROM;
  const selected = options.find((option) => option.value === current);
  const placeholder = options.find((option) => option.value === "");
  const shown = query.trim() === "" ? options : options.filter((option) => option.label.toLowerCase().includes(query.trim().toLowerCase()));

  function place() {
    const rect = button.current?.getBoundingClientRect();
    if (!rect) return;
    const below = window.innerHeight - rect.bottom;
    const up = below < 280 && rect.top > below;
    setPanel({
      position: "fixed",
      left: rect.left,
      minWidth: Math.max(rect.width, 160),
      ...(up ? { bottom: window.innerHeight - rect.top + 6 } : { top: rect.bottom + 6 }),
    });
  }

  function toggle() {
    if (disabled) return;
    if (!open) {
      place();
      setQuery("");
      setActive(Math.max(0, options.findIndex((option) => option.value === current)));
    }
    setOpen(!open);
  }

  function pick(option: Option | undefined) {
    if (!option || option.disabled) return;
    if (value === undefined) setInner(option.value);
    onChange?.({ target: { value: option.value, name: name ?? "" }, currentTarget: { value: option.value, name: name ?? "" } } as ChangeEvent<HTMLSelectElement>);
    setOpen(false);
    button.current?.focus();
  }

  function move(step: number) {
    if (!open) return toggle();
    if (shown.length > 0) setActive((active + step + shown.length) % shown.length);
  }

  function onKey(event: KeyboardEvent) {
    if (event.key === "ArrowDown") { event.preventDefault(); move(1); }
    else if (event.key === "ArrowUp") { event.preventDefault(); move(-1); }
    else if (event.key === "Enter" && open) { event.preventDefault(); pick(shown[active]); }
    else if (event.key === "Escape" && open) { event.stopPropagation(); setOpen(false); button.current?.focus(); }
  }

  useEffect(() => {
    if (!open) return;
    if (withSearch) search.current?.focus();
    const close = (event: Event) => {
      if (event instanceof MouseEvent && root.current?.contains(event.target as Node)) return;
      setOpen(false);
    };
    const follow = (event: Event) => {
      if (event.target instanceof Node && list.current?.contains(event.target)) return;
      place();
    };
    window.addEventListener("mousedown", close);
    window.addEventListener("resize", follow);
    window.addEventListener("scroll", follow, true);
    return () => {
      window.removeEventListener("mousedown", close);
      window.removeEventListener("resize", follow);
      window.removeEventListener("scroll", follow, true);
    };
  }, [open, withSearch]);

  useEffect(() => {
    if (open) list.current?.querySelector("[data-active=true]")?.scrollIntoView({ block: "nearest" });
  }, [active, open]);

  const label = selected && selected.value !== "" ? selected.label : (placeholder?.label ?? selected?.label ?? "");
  const muted = !selected || selected.value === "";

  return (
    <div ref={root} className="relative" onKeyDown={onKey}>
      {name ? <input type="hidden" name={name} value={current} /> : null}
      <button
        ref={button}
        id={id}
        type="button"
        role="combobox"
        aria-expanded={open}
        aria-controls={listId}
        aria-haspopup="listbox"
        aria-label={ariaLabel}
        aria-invalid={ariaInvalid}
        disabled={disabled}
        onClick={toggle}
        className={cn(
          "flex items-center justify-between gap-2 text-left transition-colors",
          bare ? "w-full" : cn(controlStyles, "h-10"),
          muted ? "text-slate-400" : null,
          className,
        )}
      >
        <span className="truncate">{label}</span>
        <ChevronDown className={cn("h-4 w-4 shrink-0 text-slate-400 transition-transform", open && "rotate-180")} />
      </button>

      {open ? (
        <div style={panel} className="z-[200] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
          {withSearch ? (
            <div className="relative border-b border-slate-100 p-2">
              <Search className="pointer-events-none absolute left-5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                ref={search}
                value={query}
                onChange={(event) => { setQuery(event.target.value); setActive(0); }}
                placeholder={searchPlaceholder}
                className="h-9 w-full rounded-lg bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
              />
            </div>
          ) : null}
          <ul ref={list} id={listId} role="listbox" className="max-h-60 overflow-y-auto p-1">
            {shown.map((option, index) => (
              <li
                key={option.value}
                role="option"
                aria-selected={option.value === current}
                aria-disabled={option.disabled}
                data-active={index === active}
                onMouseMove={() => setActive(index)}
                onClick={() => pick(option)}
                className={cn(
                  "flex cursor-pointer items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm",
                  index === active ? "bg-brand-50 text-brand-700" : "text-slate-700",
                  option.value === current && "font-semibold",
                  option.disabled && "cursor-not-allowed opacity-50",
                )}
              >
                <span>{option.label}</span>
                {option.value === current ? <Check className="h-4 w-4 shrink-0 text-brand-600" /> : null}
              </li>
            ))}
            {shown.length === 0 ? <li className="px-3 py-5 text-center text-sm text-slate-500">Nothing found.</li> : null}
          </ul>
        </div>
      ) : null}
    </div>
  );
}
