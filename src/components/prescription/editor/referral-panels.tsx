"use client";

import { Plus } from "lucide-react";
import type { RxReferral } from "@/types/prescription";
import { DeleteButton, RowMarker, RowsArea, fieldClass, useRows } from "./ui";

export function ReferredPanel({ items, onChange }: { items: RxReferral[]; onChange: (items: RxReferral[]) => void }) {
  const { update, remove } = useRows<RxReferral>(items, onChange);

  return (
    <>
      <RowsArea height="min-h-[140px]" area="referral">
        {items.map((item, index) => (
          <div key={index} className="flex items-start gap-2">
            <RowMarker />
            <div className="w-[40%]">
              <input
                value={item.name}
                onChange={(event) => update(index, { name: event.target.value })}
                placeholder="Name (doctor, hospital or department)"
                aria-label="Referred to"
                className={fieldClass}
              />
            </div>
            <div className="flex-1">
              <input
                value={item.note}
                onChange={(event) => update(index, { note: event.target.value })}
                placeholder="Note"
                aria-label="Referral note"
                className={fieldClass}
              />
            </div>
            <DeleteButton onClick={() => remove(index)} />
          </div>
        ))}
      </RowsArea>
      <button
        type="button"
        onClick={() => onChange([...items, { name: "", note: "" }])}
        className="mt-2 inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-700"
      >
        <Plus className="h-3.5 w-3.5" /> Add referral
      </button>
    </>
  );
}

export function SpecialNotePanel({ value, onChange }: { value: string; onChange: (value: string) => void }) {
  return (
    <textarea
      rows={4}
      value={value}
      onChange={(event) => onChange(event.target.value)}
      placeholder="Special note for the patient or pharmacist"
      aria-label="Special note"
      maxLength={2000}
      className="w-full resize-none rounded-md border-0 bg-white px-3 py-2.5 text-sm ring-1 ring-slate-200 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-[#136AFB]"
    />
  );
}
