"use client";

import { useEffect, useState } from "react";
import { searchCustomSuggestions } from "@/actions/prescriptions";
import { CUSTOM_TEXT_MAX, appendCustomItem, emptyCustomItem } from "@/lib/prescription/custom-sections";
import { cn } from "@/lib/utils";
import { RX_MAX_CUSTOM_ITEMS, type RxCustomItem, type RxCustomOptions, type RxCustomSuggestion } from "@/types/prescription";
import { DurationPicker } from "../duration-picker";
import { DeleteButton, PresetPanels, RowMarker, RowsArea, SuggestInput, fieldClass } from "./ui";

interface CustomPanelProps {
  sectionKey: string;
  options: RxCustomOptions;
  items: RxCustomItem[];
  onChange: (items: RxCustomItem[]) => void;
}

const sameText = (a: string, b: string) => a.trim().toLowerCase() === b.trim().toLowerCase();

export function CustomPanel({ sectionKey, options, items, onChange }: CustomPanelProps) {
  const [term, setTerm] = useState("");
  const [mostUsed, setMostUsed] = useState<RxCustomSuggestion[]>([]);
  const [matches, setMatches] = useState<RxCustomSuggestion[]>([]);
  const full = items.length >= RX_MAX_CUSTOM_ITEMS;
  const names = items.map((item) => item.text);
  const rows = full ? items.map((item, index) => ({ item, index })) : [...items, emptyCustomItem()].map((item, index) => ({ item, index }));
  const nameWidth = options.duration && options.note ? "w-[38%]" : options.duration || options.note ? "w-[55%]" : "flex-1";

  useEffect(() => {
    if (!options.search) return;

    let cancelled = false;
    searchCustomSuggestions(sectionKey, "").then((list) => {
      if (!cancelled) setMostUsed(list);
    });

    return () => {
      cancelled = true;
    };
  }, [sectionKey, options.search]);

  useEffect(() => {
    const value = term.trim();
    if (!options.search || value.length < 2) return;

    let cancelled = false;
    const timer = window.setTimeout(() => {
      searchCustomSuggestions(sectionKey, value).then((list) => {
        if (!cancelled) setMatches(list);
      });
    }, 200);

    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [sectionKey, term, options.search]);

  const known = options.search ? [...mostUsed, ...(term.trim().length < 2 ? [] : matches)] : [];
  const knownTexts = known.map((item) => item.text).filter((text, index, list) => list.findIndex((other) => sameText(other, text)) === index);
  const presetTexts = options.search ? mostUsed.map((item) => item.text) : [];
  const taken = (text: string) => names.some((name) => sameText(name, text));
  const suggestionFor = (text: string) => known.find((item) => sameText(item.text, text));

  function write(index: number, patch: Partial<RxCustomItem>) {
    if (index < items.length) {
      onChange(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));
      return;
    }

    if (full || !(patch.text ?? "").trim()) return;
    onChange([...items, { ...emptyCustomItem(), ...patch }]);
  }

  function setText(index: number, text: string) {
    setTerm(text);
    write(index, { text });
  }

  function pick(index: number, text: string) {
    const suggestion = suggestionFor(text);
    const current = items[index] ?? emptyCustomItem();

    write(index, {
      text,
      duration: options.duration ? current.duration || suggestion?.duration || "" : "",
      note: options.note ? current.note || suggestion?.note || "" : "",
    });
    setTerm("");
  }

  function add(text: string) {
    const value = text.trim();
    if (!value || full || taken(value)) return;
    const suggestion = suggestionFor(value);

    onChange(
      appendCustomItem(items, {
        text: value,
        duration: options.duration ? (suggestion?.duration ?? "") : "",
        note: options.note ? (suggestion?.note ?? "") : "",
      }),
    );
    setTerm("");
  }

  if (options.textarea) {
    const value = items[0]?.text ?? "";

    return (
      <textarea
        autoFocus
        rows={7}
        maxLength={CUSTOM_TEXT_MAX}
        value={value}
        onChange={(event) => onChange(event.target.value ? [{ ...emptyCustomItem(), text: event.target.value }] : [])}
        placeholder="Write here…"
        aria-label="Text"
        className="w-full resize-y rounded-md border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
      />
    );
  }

  return (
    <>
      <RowsArea area="custom">
        {rows.map(({ item, index }) => {
          const real = index < items.length;

          return (
            <div key={index} className="flex items-start gap-2">
              <RowMarker draft={!real} />
              <div className={nameWidth}>
                <SuggestInput
                  autoFocus={items.length === 0}
                  value={item.text}
                  onChange={(text) => setText(index, text)}
                  onCommit={(text) => pick(index, text)}
                  options={knownTexts.filter((text) => sameText(text, item.text) || !taken(text))}
                  placeholder={real ? undefined : "Write here…"}
                  ariaLabel="Item"
                />
              </div>
              {options.duration ? (
                <div className={options.note ? "w-[30%]" : "flex-1"}>
                  <DurationPicker
                    variant="field"
                    repeats={[]}
                    placeholder="Duration"
                    ariaLabel="Duration"
                    value={item.duration}
                    onChange={(duration) => (real ? write(index, { duration }) : undefined)}
                  />
                </div>
              ) : null}
              {options.note ? (
                <div className="flex-1">
                  <input
                    value={item.note}
                    disabled={!real}
                    onChange={(event) => write(index, { note: event.target.value })}
                    placeholder="Note"
                    aria-label="Note"
                    className={cn(fieldClass, !real && "bg-slate-50 text-slate-400")}
                  />
                </div>
              ) : null}
              <DeleteButton
                onClick={() => onChange(items.filter((_, i) => i !== index))}
                disabled={!real}
              />
            </div>
          );
        })}
        {full ? <p className="py-2 text-center text-xs text-slate-400">Limit of {RX_MAX_CUSTOM_ITEMS} items reached</p> : null}
      </RowsArea>
      {presetTexts.length > 0 ? <PresetPanels suggestions={presetTexts} selected={names} onPick={add} /> : null}
    </>
  );
}
