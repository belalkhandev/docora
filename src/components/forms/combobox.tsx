"use client";

import { useId, useMemo, useRef, useState } from "react";
import { ChevronDown, Plus } from "lucide-react";
import { Input } from "@/components/ui/field";
import { cn } from "@/lib/utils";
import { searchIn } from "@/lib/search";

interface ComboboxProps {
  id: string;
  value: string;
  onChange: (value: string) => void;
  options: readonly string[];
  placeholder?: string;
  autoFocus?: boolean;
}

const MAX_VISIBLE = 40;

/** Searchable select that also accepts a value that is not in the list. */
export function Combobox({ id, value, onChange, options, placeholder, autoFocus }: ComboboxProps) {
  const listId = useId();
  const box = useRef<HTMLDivElement>(null);
  const [open, setOpen] = useState(false);
  const [highlight, setHighlight] = useState(0);

  const term = value.trim().toLowerCase();
  const matches = useMemo(
    () => searchIn(options, term, (option) => [option]).slice(0, MAX_VISIBLE),
    [options, term],
  );
  const exact = options.some((option) => option.toLowerCase() === term);
  const custom = term !== "" && !exact;
  const rows = custom ? [value.trim(), ...matches] : matches;

  function pick(next: string) {
    onChange(next);
    setOpen(false);
  }

  return (
    <div
      ref={box}
      className="relative"
      onBlur={(event) => {
        if (!box.current?.contains(event.relatedTarget)) setOpen(false);
      }}
    >
      <Input
        id={id}
        role="combobox"
        aria-expanded={open}
        aria-controls={listId}
        aria-autocomplete="list"
        autoComplete="off"
        autoFocus={autoFocus}
        placeholder={placeholder}
        value={value}
        className="pr-9"
        onClick={() => setOpen(true)}
        onChange={(event) => {
          onChange(event.target.value);
          setHighlight(0);
          setOpen(true);
        }}
        onKeyDown={(event) => {
          if (event.key === "ArrowDown") {
            event.preventDefault();
            setOpen(true);
            setHighlight((current) => Math.min(current + 1, rows.length - 1));
          } else if (event.key === "ArrowUp") {
            event.preventDefault();
            setHighlight((current) => Math.max(current - 1, 0));
          } else if (event.key === "Enter" && open && rows[highlight]) {
            event.preventDefault();
            event.stopPropagation();
            pick(rows[highlight]);
          } else if (event.key === "Escape" && open) {
            event.stopPropagation();
            setOpen(false);
          }
        }}
      />
      <ChevronDown className="pointer-events-none absolute right-3 top-3 h-4 w-4 text-slate-400" />

      {open && rows.length > 0 ? (
        <ul
          id={listId}
          role="listbox"
          className="thin-scrollbar absolute left-0 right-0 z-20 mt-1 max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white p-1 shadow-lg"
        >
          {rows.map((row, index) => {
            const isCustom = custom && index === 0;

            return (
              <li key={`${index}-${row}`} role="option" aria-selected={index === highlight}>
                <button
                  type="button"
                  tabIndex={-1}
                  onMouseDown={(event) => event.preventDefault()}
                  onMouseEnter={() => setHighlight(index)}
                  onClick={() => pick(row)}
                  className={cn(
                    "flex w-full items-center gap-2 rounded px-2.5 py-2 text-left text-sm",
                    index === highlight ? "bg-brand-50 text-brand-800" : "text-slate-700",
                  )}
                >
                  {isCustom ? (
                    <>
                      <Plus className="h-3.5 w-3.5 shrink-0 text-brand-600" />
                      <span className="truncate">
                        Use &quot;<span className="font-semibold">{row}</span>&quot;
                      </span>
                    </>
                  ) : (
                    row
                  )}
                </button>
              </li>
            );
          })}
        </ul>
      ) : null}
    </div>
  );
}
