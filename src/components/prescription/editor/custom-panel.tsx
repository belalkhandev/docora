"use client";

import { useEffect, useState } from "react";
import { Search } from "lucide-react";
import { searchCustomSuggestions } from "@/actions/prescriptions";
import { appendCustomItem, emptyCustomItem } from "@/lib/prescription/custom-sections";
import { cn } from "@/lib/utils";
import { RX_MAX_CUSTOM_ITEMS, type RxCustomItem, type RxCustomOptions, type RxCustomSuggestion } from "@/types/prescription";
import { DurationPicker } from "../duration-picker";
import { DeleteButton, RowMarker, RowsArea, fieldClass, useRows } from "./ui";

interface CustomPanelProps {
  sectionKey: string;
  options: RxCustomOptions;
  items: RxCustomItem[];
  onChange: (items: RxCustomItem[]) => void;
}

const sameText = (a: string, b: string) => a.trim().toLowerCase() === b.trim().toLowerCase();

export function CustomPanel({ sectionKey, options, items, onChange }: CustomPanelProps) {
  const { update, remove } = useRows(items, onChange);
  const [query, setQuery] = useState("");
  const [found, setFound] = useState<RxCustomSuggestion[]>([]);
  const [highlight, setHighlight] = useState(-1);
  const term = query.trim();
  const full = items.length >= RX_MAX_CUSTOM_ITEMS;

  useEffect(() => {
    if (!options.search) return;

    let cancelled = false;
    const timer = window.setTimeout(
      () => {
        searchCustomSuggestions(sectionKey, term).then((list) => {
          if (!cancelled) setFound(list);
        });
      },
      term ? 200 : 0,
    );

    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [sectionKey, term, options.search]);

  const suggestions = options.search ? found.filter((item) => !items.some((existing) => sameText(existing.text, item.text))) : [];

  function add(item: RxCustomItem) {
    if (full) return;
    onChange(appendCustomItem(items, item));
    setQuery("");
    setHighlight(-1);
  }

  function pick(suggestion: RxCustomSuggestion) {
    add({
      text: suggestion.text,
      duration: options.duration ? suggestion.duration : "",
      note: options.note ? suggestion.note : "",
    });
  }

  return (
    <>
      <div className="relative">
        <Search className="pointer-events-none absolute left-3 top-1/2 h-[15px] w-[15px] -translate-y-1/2 text-slate-400" />
        <input
          autoFocus
          value={query}
          disabled={full}
          role={options.search ? "combobox" : undefined}
          aria-expanded={options.search ? suggestions.length > 0 : undefined}
          aria-label="Add an item"
          placeholder={
            full
              ? `Limit of ${RX_MAX_CUSTOM_ITEMS} items reached`
              : options.search
                ? "Search or type, then press Enter"
                : "Type, then press Enter"
          }
          onChange={(event) => {
            setQuery(event.target.value);
            setHighlight(-1);
          }}
          onKeyDown={(event) => {
            if (event.key === "ArrowDown" && suggestions.length > 0) {
              event.preventDefault();
              setHighlight((current) => Math.min(current + 1, suggestions.length - 1));
            } else if (event.key === "ArrowUp" && suggestions.length > 0) {
              event.preventDefault();
              setHighlight((current) => Math.max(current - 1, -1));
            } else if (event.key === "Enter") {
              event.preventDefault();
              if (highlight >= 0 && suggestions[highlight]) pick(suggestions[highlight]);
              else if (term) add(emptyCustomItem(term));
            }
          }}
          className={cn(fieldClass, "pl-9")}
        />
      </div>

      {suggestions.length > 0 ? (
        <div className="mt-2 rounded-md border border-slate-200 bg-white">
          <p className="px-3 pt-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-slate-500">
            {term ? "Matches" : "Most used"}
          </p>
          <ul role="listbox" className="thin-scrollbar max-h-[132px] overflow-y-auto py-1">
            {suggestions.map((suggestion, index) => {
              const extra = [options.duration ? suggestion.duration : "", options.note ? suggestion.note : ""]
                .filter(Boolean)
                .join(" - ");

              return (
                <li key={suggestion.text} role="option" aria-selected={index === highlight}>
                  <button
                    type="button"
                    disabled={full}
                    onClick={() => pick(suggestion)}
                    className={cn(
                      "flex w-full items-center gap-2 px-3 py-1.5 text-left text-sm text-slate-900 disabled:opacity-40",
                      index === highlight ? "bg-slate-100" : "hover:bg-slate-50",
                    )}
                  >
                    <span className="min-w-0 flex-1 truncate">
                      {suggestion.text}
                      {extra ? <span className="ml-2 text-xs text-slate-400">{extra}</span> : null}
                    </span>
                    {suggestion.uses > 0 ? <span className="shrink-0 text-[11px] text-slate-400">{suggestion.uses}x</span> : null}
                  </button>
                </li>
              );
            })}
          </ul>
        </div>
      ) : null}

      <div className="mt-3">
        <RowsArea height="h-[188px]">
          {items.length === 0 ? <p className="py-8 text-center text-xs text-slate-400">Nothing added yet</p> : null}
          {items.map((item, index) => (
            <div key={index} className="flex items-start gap-2">
              <RowMarker />
              <div className="min-w-0 flex-1">
                <input
                  value={item.text}
                  onChange={(event) => update(index, { text: event.target.value })}
                  aria-label="Item"
                  className={fieldClass}
                />
              </div>
              {options.duration ? (
                <div className="w-[30%]">
                  <DurationPicker
                    variant="field"
                    repeats={[]}
                    placeholder="Duration"
                    ariaLabel="Duration"
                    value={item.duration}
                    onChange={(duration) => update(index, { duration })}
                  />
                </div>
              ) : null}
              {options.note ? (
                <div className="w-[34%]">
                  <input
                    value={item.note}
                    onChange={(event) => update(index, { note: event.target.value })}
                    placeholder="Note"
                    aria-label="Note"
                    className={fieldClass}
                  />
                </div>
              ) : null}
              <DeleteButton onClick={() => remove(index)} />
            </div>
          ))}
        </RowsArea>
        <p className="mt-1.5 text-right text-[11px] text-slate-400">
          {items.length} / {RX_MAX_CUSTOM_ITEMS}
        </p>
      </div>
    </>
  );
}
