"use client";

import { useState, type ReactNode } from "react";
import { Check, Pencil, Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

interface RecordListProps<T> {
  items: T[];
  onChange: (items: T[]) => void;
  blank: () => T;
  icon: ReactNode;
  addLabel: string;
  emptyLabel: string;
  card: (item: T) => { title: string; details: string[] };
  /** First validation message for the saved item at this index, if any. */
  errorFor: (index: number) => string | undefined;
  isValid: (draft: T) => boolean;
  form: (draft: T, update: (patch: Partial<T>) => void) => ReactNode;
}

interface Editing<T> {
  index: number | null;
  draft: T;
}

export function RecordList<T>({
  items,
  onChange,
  blank,
  icon,
  addLabel,
  emptyLabel,
  card,
  errorFor,
  isValid,
  form,
}: RecordListProps<T>) {
  const [editing, setEditing] = useState<Editing<T> | null>(null);

  function save() {
    if (!editing || !isValid(editing.draft)) return;
    const { index, draft } = editing;
    onChange(index === null ? [...items, draft] : items.map((item, i) => (i === index ? draft : item)));
    setEditing(null);
  }

  function editor(current: Editing<T>) {
    return (
      <div
        className="space-y-4 rounded-lg border border-brand-300 bg-brand-50/30 p-4"
        onKeyDown={(event) => {
          if (event.key === "Enter" && event.target instanceof HTMLInputElement) {
            event.preventDefault();
            save();
          }
          if (event.key === "Escape") setEditing(null);
        }}
      >
        {form(current.draft, (patch) =>
          setEditing((state) => (state ? { ...state, draft: { ...state.draft, ...patch } } : state)),
        )}
        <div className="flex justify-end gap-2">
          <Button variant="secondary" size="sm" onClick={() => setEditing(null)}>
            Cancel
          </Button>
          <Button size="sm" onClick={save} disabled={!isValid(current.draft)}>
            <Check className="h-3.5 w-3.5" />
            {current.index === null ? "Add" : "Done"}
          </Button>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-3">
      {items.length === 0 && editing?.index !== null ? (
        <p className="rounded-lg border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
          {emptyLabel}
        </p>
      ) : null}

      {items.map((item, index) => {
        if (editing?.index === index) return <div key={index}>{editor(editing)}</div>;

        const { title, details } = card(item);
        const error = errorFor(index);

        return (
          <div
            key={index}
            className={cn(
              "flex items-center gap-4 rounded-lg border bg-white px-4 py-3.5",
              error ? "border-rose-300" : "border-slate-200",
            )}
          >
            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
              {icon}
            </span>
            <div className="min-w-0 flex-1">
              <p className="text-sm font-semibold text-slate-900">{title || "Untitled"}</p>
              <p className="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-sm text-slate-600">
                {details.filter(Boolean).map((part, i) => (
                  <span key={i} className="inline-flex items-center gap-2.5">
                    {i > 0 ? <span className="h-3.5 w-px bg-slate-300" aria-hidden /> : null}
                    {part}
                  </span>
                ))}
              </p>
              {error ? <p className="mt-1 text-xs text-rose-600">{error}</p> : null}
            </div>
            <div className="flex shrink-0 gap-1">
              <Button variant="ghost" size="icon" aria-label="Edit" onClick={() => setEditing({ index, draft: item })}>
                <Pencil className="h-4 w-4" />
              </Button>
              <Button
                variant="danger"
                size="icon"
                aria-label="Remove"
                onClick={() => {
                  setEditing(null);
                  onChange(items.filter((_, i) => i !== index));
                }}
              >
                <Trash2 className="h-4 w-4" />
              </Button>
            </div>
          </div>
        );
      })}

      {editing?.index === null ? (
        editor(editing)
      ) : (
        <Button variant="secondary" size="sm" onClick={() => setEditing({ index: null, draft: blank() })}>
          <Plus className="h-3.5 w-3.5" />
          {addLabel}
        </Button>
      )}
    </div>
  );
}
