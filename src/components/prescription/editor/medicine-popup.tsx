"use client";

import { useEffect, useLayoutEffect, useRef, useState, type CSSProperties, type KeyboardEvent } from "react";
import { createPortal } from "react-dom";
import { Star, X } from "lucide-react";
import { fetchRxAlternatives } from "@/actions/prescriptions";
import { drugTitle } from "@/lib/prescription/content";
import { DOSE_SOURCES, doseNote, doseText } from "@/lib/prescription/dosage";
import { cn } from "@/lib/utils";
import type { CatalogDrug, RxDoseSuggestion, RxDrugAlternatives } from "@/types/prescription";

const WIDTH = 640;
const HEIGHT = 340;
const EDGE = 8;
const ITEM = "[data-popup-item]:not(:disabled)";

function usePopupPosition(anchor: () => HTMLElement | null) {
  const [style, setStyle] = useState<CSSProperties>({ position: "fixed", left: -9999, top: -9999 });
  const anchorRef = useRef(anchor);
  anchorRef.current = anchor;

  useLayoutEffect(() => {
    let frame = 0;
    let last = "";

    const place = () => {
      const rect = anchorRef.current()?.getBoundingClientRect();

      if (rect) {
        const width = Math.min(WIDTH, window.innerWidth - EDGE * 2);
        const height = Math.min(HEIGHT, window.innerHeight - EDGE * 2);
        const below = rect.bottom + 4;
        const above = rect.top - height - 4;
        const top = below + height <= window.innerHeight - EDGE ? below : above >= EDGE ? above : window.innerHeight - height - EDGE;
        const left = Math.max(EDGE, Math.min(rect.right - width, window.innerWidth - width - EDGE));
        const next: CSSProperties = { position: "fixed", left, top, width, height };
        const key = JSON.stringify(next);

        if (key !== last) {
          last = key;
          setStyle(next);
        }
      }

      frame = window.requestAnimationFrame(place);
    };
    place();

    return () => window.cancelAnimationFrame(frame);
  }, []);

  return style;
}

interface MedicinePopupProps {
  drug: CatalogDrug;
  anchor: () => HTMLElement | null;
  age: number | null;
  added: string[];
  version: number;
  busy: boolean;
  takeFocus: boolean;
  onUse: (drug: CatalogDrug, suggestion?: RxDoseSuggestion) => void;
  onToggleDefault: (drug: CatalogDrug, suggestion: RxDoseSuggestion) => void;
  onClose: (refocus: boolean) => void;
}

export function MedicinePopup({ drug, anchor, age, added, version, busy, takeFocus, onUse, onToggleDefault, onClose }: MedicinePopupProps) {
  const name = drugTitle(drug);
  const suggestions = drug.suggestions ?? [];
  const style = usePopupPosition(anchor);
  const root = useRef<HTMLDivElement>(null);
  const closeRef = useRef(onClose);
  closeRef.current = onClose;
  const [tab, setTab] = useState<"suggestions" | "similar">(suggestions.length > 0 ? "suggestions" : "similar");
  const [filter, setFilter] = useState("");
  const [similar, setSimilar] = useState<RxDrugAlternatives | null>(null);
  const [total, setTotal] = useState<number | null>(drug.comparable ? null : 0);
  const [page, setPage] = useState(1);
  const [failed, setFailed] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const request = useRef(0);

  useEffect(() => {
    if (!drug.comparable) return;
    const current = ++request.current;
    const timer = window.setTimeout(
      async () => {
        const found = await fetchRxAlternatives(name, filter, 1, age);
        if (current !== request.current) return;
        setFailed(!found);
        setSimilar(found);
        setPage(1);
        setLoadingMore(false);
        if (found && !filter.trim()) setTotal(found.total);
      },
      filter ? 200 : 0,
    );

    return () => window.clearTimeout(timer);
  }, [name, filter, age, version, drug.comparable]);

  async function showMore() {
    const current = request.current;
    setLoadingMore(true);
    const found = await fetchRxAlternatives(name, filter, page + 1, age);
    if (current !== request.current) return;
    setLoadingMore(false);
    if (!found) return;
    setSimilar((previous) => ({ ...found, items: [...(previous?.items ?? []), ...found.items] }));
    setPage(page + 1);
  }

  useEffect(() => {
    const onKey = (event: globalThis.KeyboardEvent) => {
      if (event.key !== "Escape") return;
      event.preventDefault();
      event.stopPropagation();
      closeRef.current(true);
    };
    const onDown = (event: MouseEvent) => {
      const target = event.target;
      if (target instanceof Element && target.closest("[data-rx-more]")) return;
      if (target instanceof Node && !root.current?.contains(target)) closeRef.current(false);
    };
    window.addEventListener("keydown", onKey, true);
    document.addEventListener("mousedown", onDown);

    return () => {
      window.removeEventListener("keydown", onKey, true);
      document.removeEventListener("mousedown", onDown);
    };
  }, []);

  const positioned = style.width !== undefined;

  useEffect(() => {
    if (takeFocus && positioned) root.current?.querySelector<HTMLElement>(ITEM)?.focus();
  }, [takeFocus, positioned]);

  function handleKeyDown(event: KeyboardEvent<HTMLDivElement>) {
    if (event.key === "ArrowLeft" && !(event.target instanceof HTMLInputElement)) {
      event.preventDefault();
      onClose(true);
      return;
    }
    if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return;
    event.preventDefault();
    const items = Array.from(root.current?.querySelectorAll<HTMLElement>(ITEM) ?? []);
    const index = items.indexOf(document.activeElement as HTMLElement);
    const next = event.key === "ArrowDown" ? Math.min(index + 1, items.length - 1) : Math.max(index - 1, 0);
    items[next]?.focus();
  }

  const menu = [
    { key: "suggestions" as const, label: "Suggestions", count: suggestions.length },
    { key: "similar" as const, label: "Similar medicines", count: total },
  ];

  return createPortal(
    <div
      ref={root}
      data-rx-portal
      role="dialog"
      aria-label={`Suggestions and similar medicines for ${name}`}
      onKeyDown={handleKeyDown}
      style={style}
      className="z-[70] flex flex-col overflow-hidden rounded-lg border border-[#136AFB] bg-white shadow-[0_18px_44px_rgba(15,23,42,0.28)] print:hidden"
    >
      <div className="flex items-center gap-2 border-b border-slate-200 py-2 pl-3.5 pr-2">
        <p className="truncate text-sm font-bold text-slate-900">{name}</p>
        <p className="min-w-0 truncate text-xs text-slate-500">{drug.generic}</p>
        <button
          type="button"
          onClick={() => onClose(true)}
          aria-label="Close"
          className="ml-auto shrink-0 rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
        >
          <X className="h-4 w-4" />
        </button>
      </div>
      <div className="grid min-h-0 flex-1 grid-cols-1 grid-rows-[auto_minmax(0,1fr)] sm:grid-cols-[168px_minmax(0,1fr)] sm:grid-rows-1">
        <div role="tablist" className="flex gap-1 border-b border-slate-200 bg-slate-50 p-1.5 sm:flex-col sm:border-b-0 sm:border-r">
          {menu.map((item) => (
            <button
              key={item.key}
              type="button"
              role="tab"
              aria-selected={tab === item.key}
              onClick={() => setTab(item.key)}
              className={cn(
                "flex flex-1 items-center justify-between gap-1.5 rounded-md px-2.5 py-2 text-left text-[13px] sm:flex-none",
                tab === item.key ? "bg-blue-50 font-bold text-[#136AFB]" : "text-slate-700 hover:bg-slate-100",
              )}
            >
              <span>{item.label}</span>
              <span>{item.count}</span>
            </button>
          ))}
        </div>
        <div key={tab} className="thin-scrollbar min-w-0 overflow-y-auto p-1.5">
          {tab === "suggestions" ? (
            suggestions.length === 0 ? (
              <p className="px-3 py-8 text-center text-sm text-slate-500">No suggestion yet for this medicine.</p>
            ) : (
              suggestions.map((suggestion, index) => {
                const isDefault = suggestion.source === "default";
                const action = isDefault ? "Remove default" : "Set as my default";

                return (
                  <div key={index} className="flex items-center gap-1 rounded-md hover:bg-blue-50 focus-within:bg-blue-50">
                    <button
                      type="button"
                      data-popup-item
                      onClick={() => onUse(drug, suggestion)}
                      className="flex min-w-0 flex-1 items-center justify-between gap-3 px-2.5 py-2 text-left"
                    >
                      <span className="min-w-0">
                        <span className={cn("block text-[10px] font-bold uppercase tracking-wide", DOSE_SOURCES[suggestion.source].tone)}>
                          {DOSE_SOURCES[suggestion.source].label}
                        </span>
                        <span className="block text-sm text-slate-900">{doseText(suggestion.steps)}</span>
                      </span>
                      <span className="max-w-[40%] shrink-0 truncate text-xs text-slate-500">{doseNote(suggestion)}</span>
                    </button>
                    <button
                      type="button"
                      disabled={busy}
                      onClick={() => onToggleDefault(drug, suggestion)}
                      aria-label={action}
                      aria-pressed={isDefault}
                      title={action}
                      className={cn("shrink-0 rounded p-2 disabled:opacity-40", isDefault ? "text-violet-700" : "text-slate-400 hover:text-violet-700")}
                    >
                      <Star className={cn("h-4 w-4", isDefault && "fill-current")} />
                    </button>
                  </div>
                );
              })
            )
          ) : !drug.comparable ? (
            <p className="px-3 py-8 text-center text-sm text-slate-500">Similar medicines need a known generic and strength.</p>
          ) : (
            <>
              <input
                data-popup-item
                value={filter}
                maxLength={60}
                onChange={(event) => setFilter(event.target.value)}
                placeholder="Filter by brand or company"
                aria-label="Filter similar medicines"
                className="mb-1.5 block h-9 w-full rounded-md border border-slate-200 px-2.5 text-[13px] text-slate-900 focus:border-[#136AFB] focus:outline-none"
              />
              {failed ? (
                <p className="px-3 py-6 text-center text-sm text-red-600">Could not load similar medicines. Close this and try again.</p>
              ) : !similar ? (
                <p className="px-3 py-6 text-center text-sm text-slate-500">Loading…</p>
              ) : similar.items.length === 0 ? (
                <p className="px-3 py-6 text-center text-sm text-slate-500">
                  {filter.trim() ? "No medicine matches this filter." : "No similar medicine found."}
                </p>
              ) : (
                <>
                  {similar.items.map((item) => {
                    const title = drugTitle(item);
                    const isAdded = added.includes(title.trim());
                    const details = [item.company, item.used ? `used ${item.used}×` : "", isAdded ? "already added" : ""].filter(Boolean).join(" · ");

                    return (
                      <button
                        key={title}
                        type="button"
                        data-popup-item
                        disabled={isAdded}
                        onClick={() => onUse(item)}
                        className="block w-full border-b border-slate-100 px-2.5 py-2 text-left hover:bg-blue-50 focus:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
                      >
                        <span className="block truncate text-sm font-semibold text-slate-900">{title}</span>
                        {details ? <span className="block truncate text-xs text-slate-500">{details}</span> : null}
                      </button>
                    );
                  })}
                  {similar.hasMore ? (
                    <button
                      type="button"
                      data-popup-item
                      disabled={loadingMore}
                      onClick={showMore}
                      className="w-full py-2 text-center text-[13px] font-semibold text-[#136AFB] hover:bg-blue-50 disabled:opacity-50"
                    >
                      {loadingMore ? "Loading…" : "Show more"}
                    </button>
                  ) : null}
                </>
              )}
              <p className="px-2.5 py-2 text-xs text-slate-400">Same generic, form, strength and release type.</p>
            </>
          )}
        </div>
      </div>
    </div>,
    document.body,
  );
}
